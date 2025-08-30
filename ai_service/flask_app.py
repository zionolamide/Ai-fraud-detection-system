from flask import Flask, request, jsonify
from flask_cors import CORS
import math
import json

app = Flask(__name__)
CORS(app)

def sigmoid(x: float) -> float:
    return 1 / (1 + math.exp(-x))

def linear_model_score(features, weights, bias):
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

@app.route('/score/transaction', methods=['POST'])
def score_transaction():
    try:
        payload = request.get_json()
        
        # Feature engineering
        amount_ratio = payload['amount'] / max(1.0, payload.get('userMedianAmount', 50.0))
        geo_mismatch = 1.0 if payload.get('binCountry', '') != payload.get('country', '') else 0.0
        cvv_fail = 1.0 if payload.get('cvvMatch', 1) == 0 else 0.0
        avs_fail = 1.0 if payload.get('avsMatch', 1) == 0 else 0.0
        hour_of_day = payload.get('hourOfDay', 12)
        night = 1.0 if (hour_of_day < 6 or hour_of_day > 23) else 0.0

        features = {
            "amount_ratio": amount_ratio,
            "velocity10m": float(payload.get('velocity10m', 0)),
            "velocity30m": float(payload.get('velocity30m', 0)),
            "geo_mismatch": geo_mismatch,
            "cvv_fail": cvv_fail,
            "avs_fail": avs_fail,
            "night": night,
            "is_new_device": float(payload.get('isNewDevice', 0)),
            "mcc_risk": 1.0 if payload.get('mcc', 5999) in {4812, 5732, 7995, 5122} else 0.0,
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
            action = "step_up"
        else:
            action = "block"

        top_factors = result["contributions"][:3]
        return jsonify({
            "score": round(score, 3),
            "topFactors": top_factors,
            "recommendedAction": action,
            "confidence": round(1 - abs(0.5 - score) * 2, 3),
        })
    except Exception as e:
        return jsonify({"error": str(e)}), 400

@app.route('/score/login', methods=['POST'])
def score_login():
    try:
        payload = request.get_json()
        
        features = {
            "failed_attempts": float(payload.get('failedAttempts', 0)),
            "new_device": float(payload.get('newDevice', 0)),
            "geo_jump": 1.0 if payload.get('geoDistanceKm', 0) > 1000 else 0.0,
            "login_velocity": float(payload.get('loginVelocity1h', 0)),
            "behavior_dev": float(payload.get('behaviorDeviation', 0)),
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
        return jsonify({
            "score": round(score, 3),
            "topFactors": top_factors,
            "recommendedAction": action,
            "confidence": round(1 - abs(0.5 - score) * 2, 3),
        })
    except Exception as e:
        return jsonify({"error": str(e)}), 400

@app.route('/score/return', methods=['POST'])
def score_return():
    try:
        payload = request.get_json()
        
        # Simple keyword score for reason (mini NLP)
        reason_lower = payload.get('reasonText', '').lower()
        keyword_hits = sum(1 for kw in ["not as described", "defect", "broken", "never arrived", "fake", "damaged"] if kw in reason_lower)
        sentiment_penalty = 0.0

        features = {
            "user_return_rate": float(payload.get('userReturnRate', 0.1)),
            "category_risk": float(payload.get('itemCategoryRisk', 0.2)),
            "quick_return": 1.0 if payload.get('daysSincePurchase', 10) < 7 else 0.0,
            "late_return": 1.0 if payload.get('daysSincePurchase', 10) > 30 else 0.0,
            "low_image_match": 1.0 - float(payload.get('imageMatchScore', 0.8)),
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
        return jsonify({
            "score": round(score, 3),
            "topFactors": top_factors,
            "recommendedAction": action,
            "confidence": round(1 - abs(0.5 - score) * 2, 3),
        })
    except Exception as e:
        return jsonify({"error": str(e)}), 400

@app.route('/health', methods=['GET'])
def health_check():
    return jsonify({"status": "healthy", "service": "fraud-detection"})

if __name__ == '__main__':
    app.run(host='127.0.0.1', port=8000, debug=True)
