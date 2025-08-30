@echo off
echo Starting AI Fraud Detection System...

echo Starting XAMPP services...
start "" "C:\xampp\xampp-control.exe"

echo Starting AI service...
cd ai_service
start cmd /k "python -m pip install -r requirements.txt && uvicorn main:app --host 127.0.0.1 --port 8000"

echo Opening application in browser...
timeout /t 5
start http://localhost/Ai-fraud-detection-system/index.html

echo System started successfully!