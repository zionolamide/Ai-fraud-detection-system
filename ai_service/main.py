from fastapi import FastAPI
from pydantic import BaseModel, Field
from typing import List, Dict, Any
import math


app = FastAPI(title="AI Fraud Scoring Service", version="0.1.0")


def sigmoid(x: float) -> float:
    return 1 / (1 + math.exp(-x))


def linear_model_score(features: Dict[str, float], weights: Dict[str, float], bias: float) -> Dict[str, Any]:
    # Linear combination
    z = bias
    contributions = []
    for name, value in features.items():
        w = weights.get(name, 0.0)
        contrib = w * value
        z += contrib
        contributions.append({
            "feature": name,
            "value": value,
            "weight": w,
            "contribution": contrib,
        })
    score = sigmoid(z)
    # Sort by absolute contribution for explainability
    contributions.sort(key=lambda c: abs(c["contribution"]), reverse=True)
    return {"score": max(0.0, min(1.0, score)), "contributions": contributions}


class TransactionInput(BaseModel):
    userId: str
    amount: float
    currency: str = Field(default="USD")
    mcc: int = Field(default=5999)
    deviceFingerprint: str
    ip: str
    country: str
    cvvMatch: int = Field(ge=0, le=1)
    avsMatch: int = Field(ge=0, le=1)
    velocity10m: int = Field(default=0)  # transactions in last 10 minutes
    velocity30m: int = Field(default=0)
    binCountry: str
    userMedianAmount: float = Field(default=50.0)
    hourOfDay: int = Field(ge=0, le=23, default=12)
    isNewDevice: int = Field(ge=0, le=1, default=0)


class LoginInput(BaseModel):
    userId: str
    deviceFingerprint: str
    ip: str
    country: str
    failedAttempts: int = Field(default=0)
    newDevice: int = Field(ge=0, le=1, default=0)
    geoDistanceKm: float = Field(default=0.0)
    loginVelocity1h: int = Field(default=0)
    behaviorDeviation: float = Field(default=0.0)  # simple z-score like metric


class ReturnInput(BaseModel):
    userId: str
    transactionId: str
    reasonText: str
    userReturnRate: float = Field(ge=0.0, le=1.0, default=0.1)
    itemCategoryRisk: float = Field(ge=0.0, le=1.0, default=0.2)
    daysSincePurchase: int = Field(default=10)
    imageMatchScore: float = Field(ge=0.0, le=1.0, default=0.8)  # 1.0 means perfect match


@app.post("/score/transaction")
def score_transaction(payload: TransactionInput) -> Dict[str, Any]:
    # Feature engineering (simple and transparent)
    amount_ratio = payload.amount / max(1.0, payload.userMedianAmount)
    geo_mismatch = 1.0 if payload.binCountry != payload.country else 0.0
    cvv_fail = 1.0 if payload.cvvMatch == 0 else 0.0
    avs_fail = 1.0 if payload.avsMatch == 0 else 0.0
    night = 1.0 if (payload.hourOfDay < 6 or payload.hourOfDay > 23) else 0.0

    features = {
        "amount_ratio": amount_ratio,
        "velocity10m": float(payload.velocity10m),
        "velocity30m": float(payload.velocity30m),
        "geo_mismatch": geo_mismatch,
        "cvv_fail": cvv_fail,
        "avs_fail": avs_fail,
        "night": night,
        "is_new_device": float(payload.isNewDevice),
        # simple MCC risk: electronics/high-risk categories around 4812, 5732 etc.
        "mcc_risk": 1.0 if payload.mcc in {4812, 5732, 7995, 5122} else 0.0,
    }

    weights = {
        "amount_ratio": 0.45,
        "velocity10m": 0.12,
        "velocity30m": 0.10,
        "geo_mismatch": 0.38,
        "cvv_fail": 0.50,
        "avs_fail": 0.35,
        "night": 0.08,
        "is_new_device": 0.25,
        "mcc_risk": 0.15,
    }
    bias = -1.25

    result = linear_model_score(features, weights, bias)

    score = result["score"]
    if score < 0.5:
        action = "allow"
    elif score < 0.8:
        action = "step_up"  # OTP/3DS
    else:
        action = "block"

    top_factors = result["contributions"][:3]
    return {
        "score": round(score, 3),
        "topFactors": top_factors,
        "recommendedAction": action,
        "confidence": round(1 - abs(0.5 - score) * 2, 3),
    }


@app.post("/score/login")
def score_login(payload: LoginInput) -> Dict[str, Any]:
    features = {
        "failed_attempts": float(payload.failedAttempts),
        "new_device": float(payload.newDevice),
        "geo_jump": 1.0 if payload.geoDistanceKm > 1000 else 0.0,
        "login_velocity": float(payload.loginVelocity1h),
        "behavior_dev": float(payload.behaviorDeviation),
    }
    weights = {
        "failed_attempts": 0.28,
        "new_device": 0.30,
        "geo_jump": 0.35,
        "login_velocity": 0.15,
        "behavior_dev": 0.22,
    }
    bias = -1.0

    result = linear_model_score(features, weights, bias)
    score = result["score"]
    if score < 0.4:
        action = "allow"
    elif score < 0.75:
        action = "mfa"
    else:
        action = "lock"
    top_factors = result["contributions"][:3]
    return {
        "score": round(score, 3),
        "topFactors": top_factors,
        "recommendedAction": action,
        "confidence": round(1 - abs(0.5 - score) * 2, 3),
    }


@app.post("/score/return")
def score_return(payload: ReturnInput) -> Dict[str, Any]:
    # Simple keyword score for reason (mini NLP)
    reason_lower = payload.reasonText.lower()
    keyword_hits = sum(1 for kw in ["not as described", "defect", "broken", "never arrived", "fake", "damaged"] if kw in reason_lower)
    sentiment_penalty = 0.0  # keep neutral; extend later if needed

    features = {
        "user_return_rate": float(payload.userReturnRate),
        "category_risk": float(payload.itemCategoryRisk),
        "quick_return": 1.0 if payload.daysSincePurchase < 7 else 0.0,
        "late_return": 1.0 if payload.daysSincePurchase > 30 else 0.0,
        "low_image_match": 1.0 - float(payload.imageMatchScore),
        "keyword_hits": float(keyword_hits),
        "sentiment": float(sentiment_penalty),
    }
    weights = {
        "user_return_rate": 0.40,
        "category_risk": 0.20,
        "quick_return": 0.15,
        "late_return": 0.05,
        "low_image_match": 0.25,
        "keyword_hits": 0.10,
        "sentiment": 0.05,
    }
    bias = -0.9

    result = linear_model_score(features, weights, bias)
    score = result["score"]
    if score < 0.45:
        action = "approve"
    elif score < 0.75:
        action = "review"
    else:
        action = "reject"
    top_factors = result["contributions"][:3]
    return {
        "score": round(score, 3),
        "topFactors": top_factors,
        "recommendedAction": action,
        "confidence": round(1 - abs(0.5 - score) * 2, 3),
    }


