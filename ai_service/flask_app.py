from flask import Flask, request, jsonify
from flask_cors import CORS
import math
import json

app = Flask(__name__)
CORS(app)

def sigmoid(x: float) -> float:
    return 1 / (1 + math.exp(-x))

def enhanced_linear_model_score(features, weights, bias, time_factor=1.0, device_factor=1.0):
    # Enhanced linear combination with time and device factors
    z = bias
    contributions = []

    # Apply time-based adjustments (higher risk during unusual hours)
    hour = features.get('hourOfDay', 12)
    if hour < 6 or hour > 22:
        time_factor = 1.3  # 30% higher risk at night
    elif hour >= 9 and hour <= 17:
        time_factor = 0.9  # 10% lower risk during business hours

    # Apply device-based adjustments
    if features.get('isNewDevice', 0) == 1:
        device_factor = 1.4  # 40% higher risk for new devices

    for name, value in features.items():
        w = weights.get(name, 0.0)
        contrib = w * value * time_factor * device_factor
        z += contrib
        contributions.append({
            "feature": name,
            "value": value,
            "weight": w,
            "time_factor": time_factor,
            "device_factor": device_factor,
            "contribution": contrib,
        })

    score = sigmoid(z)
    # Sort by absolute contribution for explainability
    contributions.sort(key=lambda c: abs(c["contribution"]), reverse=True)
    return {"score": max(0.0, min(1.0, score)), "contributions": contributions, "time_factor": time_factor, "device_factor": device_factor}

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

        result = enhanced_linear_model_score(features, weights, bias)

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

        result = enhanced_linear_model_score(features, weights, bias)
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

        result = enhanced_linear_model_score(features, weights, bias)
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

@app.route('/score/registration', methods=['POST'])
def score_registration():
    try:
        payload = request.get_json()

        # Disposable email detection (common disposable email domains)
        disposable_domains = [
            '10minutemail.com', 'guerrillamail.com', 'mailinator.com', 'temp-mail.org',
            'throwaway.email', 'yopmail.com', 'maildrop.cc', 'tempail.com', 'dispostable.com'
        ]
        email_domain = payload.get('email', '').split('@')[-1].lower()
        is_disposable_email = 1.0 if email_domain in disposable_domains else 0.0

        # IP reputation analysis (simplified - in production would use external services)
        ip_address = payload.get('ipAddress', '')
        is_vpn_proxy = 0.0  # Would be determined by external IP reputation service
        is_high_risk_country = 0.0  # Would be determined by geolocation service

        # Registration velocity analysis
        registrations_last_hour = float(payload.get('registrationsLastHour', 0))
        registrations_last_day = float(payload.get('registrationsLastDay', 0))

        # Device fingerprint analysis
        device_fingerprint = payload.get('deviceFingerprint', '')
        is_shared_device = 1.0 if payload.get('accountsOnDevice', 1) > 3 else 0.0

        # Promotional abuse detection
        has_promotional_code = 1.0 if payload.get('promotionalCode', '') else 0.0
        multiple_accounts_same_ip = 1.0 if payload.get('accountsFromSameIP', 0) > 2 else 0.0

        # Time-based analysis
        hour_of_day = payload.get('hourOfDay', 12)
        unusual_registration_time = 1.0 if (hour_of_day < 6 or hour_of_day > 22) else 0.0

        # Username analysis
        username = payload.get('username', '').lower()
        suspicious_username_patterns = ['test', 'fake', 'spam', 'bot', 'promo', 'free']
        has_suspicious_username = 1.0 if any(pattern in username for pattern in suspicious_username_patterns) else 0.0

        # Password strength analysis (weak passwords are suspicious for fake accounts)
        password_length = len(payload.get('password', ''))
        has_weak_password = 1.0 if password_length < 6 else 0.0

        features = {
            "disposable_email": is_disposable_email,
            "vpn_proxy_ip": is_vpn_proxy,
            "high_risk_country": is_high_risk_country,
            "registrations_last_hour": registrations_last_hour,
            "registrations_last_day": registrations_last_day,
            "shared_device": is_shared_device,
            "promotional_code": has_promotional_code,
            "multiple_accounts_same_ip": multiple_accounts_same_ip,
            "unusual_registration_time": unusual_registration_time,
            "suspicious_username": has_suspicious_username,
            "weak_password": has_weak_password,
        }

        weights = {
            "disposable_email": 0.40,  # High weight for disposable emails
            "vpn_proxy_ip": 0.35,  # High weight for VPN/proxy usage
            "high_risk_country": 0.25,  # Moderate weight for high-risk countries
            "registrations_last_hour": 0.30,  # High velocity is suspicious
            "registrations_last_day": 0.20,  # Daily velocity analysis
            "shared_device": 0.25,  # Multiple accounts from same device
            "promotional_code": 0.15,  # Promotional abuse detection
            "multiple_accounts_same_ip": 0.35,  # IP-based abuse detection
            "unusual_registration_time": 0.10,  # Unusual timing
            "suspicious_username": 0.20,  # Suspicious username patterns
            "weak_password": 0.15,  # Weak passwords for fake accounts
        }
        bias = -1.5  # More conservative bias for registration

        result = enhanced_linear_model_score(features, weights, bias)
        score = result["score"]

        # Determine action based on score
        if score < 0.3:
            action = "allow"
            risk_level = "low"
        elif score < 0.6:
            action = "review"
            risk_level = "medium"
        elif score < 0.8:
            action = "challenge"
            risk_level = "high"
        else:
            action = "block"
            risk_level = "critical"

        top_factors = result["contributions"][:5]  # More factors for registration analysis

        # Additional analysis for promotional abuse
        promotional_abuse_score = 0.0
        if has_promotional_code and (multiple_accounts_same_ip or registrations_last_hour > 5):
            promotional_abuse_score = 0.8
            action = "block"  # Block promotional abuse attempts

        return jsonify({
            "score": round(score, 3),
            "riskLevel": risk_level,
            "topFactors": top_factors,
            "recommendedAction": action,
            "confidence": round(1 - abs(0.5 - score) * 2, 3),
            "promotionalAbuseScore": round(promotional_abuse_score, 3),
            "analysis": {
                "disposableEmailDetected": bool(is_disposable_email),
                "suspiciousUsername": bool(has_suspicious_username),
                "weakPassword": bool(has_weak_password),
                "highVelocityRegistration": registrations_last_hour > 5,
                "potentialPromotionalAbuse": promotional_abuse_score > 0.5
            }
        })
    except Exception as e:
        return jsonify({"error": str(e)}), 400

@app.route('/health', methods=['GET'])
def health_check():
    return jsonify({"status": "healthy", "service": "fraud-detection"})

if __name__ == '__main__':
    app.run(host='127.0.0.1', port=8000, debug=True)
