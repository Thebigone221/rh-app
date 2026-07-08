from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from typing import Optional, List
import random
from models.predictors import TurnoverPredictor, PerformancePredictor, CVMatchingService
from utils.chatbot import ChatbotRH

app = FastAPI(
    title="Service IA RH - Sonatel",
    description="API de services IA pour la gestion des ressources humaines",
    version="2.0.0"
)

# Modèles de données
class TurnoverRequest(BaseModel):
    employe_id: int
    age: Optional[int] = None
    anciennete: Optional[int] = None
    salaire: Optional[float] = None
    departement: Optional[str] = None
    evaluations_precedentes: Optional[List[float]] = None

class PerformanceRequest(BaseModel):
    employe_id: int
    evaluations_anterieures: Optional[List[float]] = None
    competences: Optional[List[str]] = None

class CVMatchRequest(BaseModel):
    cv_text: str
    offre_description: str
    competences_requises: List[str]

class ChatbotRequest(BaseModel):
    message: str
    contexte: Optional[str] = None

# Initialisation des prédicteurs ML
turnover_predictor = TurnoverPredictor()
performance_predictor = PerformancePredictor()
cv_matcher = CVMatchingService()
chatbot = ChatbotRH()

@app.get("/health")
def health_check():
    return {"status": "healthy", "service": "ia-rh-sonatel", "version": "2.0.0"}

@app.post("/predict/turnover")
def predict_turnover(data: TurnoverRequest):
    result = turnover_predictor.predict(
        age=data.age,
        anciennete=data.anciennete,
        salaire=data.salaire,
        evaluations_precedentes=data.evaluations_precedentes,
        departement=data.departement,
    )
    result["employe_id"] = data.employe_id
    return result

@app.post("/predict/performance")
def predict_performance(data: PerformanceRequest):
    result = performance_predictor.predict(
        evaluations_anterieures=data.evaluations_anterieures,
        competences=data.competences,
    )
    result["employe_id"] = data.employe_id
    return result

@app.post("/match/cv")
def match_cv(data: CVMatchRequest):
    return cv_matcher.match(
        cv_text=data.cv_text,
        offre_description=data.offre_description,
        competences_requises=data.competences_requises,
    )

@app.post("/chatbot")
def chatbot_response(data: ChatbotRequest):
    return chatbot.respond(data.message, data.contexte)

@app.get("/analytics/dashboard")
def dashboard():
    return {
        "total_predictions": random.randint(100, 500),
        "turnover_moyen": round(random.uniform(0.1, 0.3), 2),
        "performance_moyenne": round(random.uniform(0.6, 0.9), 2),
        "employes_risque_eleve": random.randint(5, 20),
        "tendances": {
            "turnover": random.choice(["stable", "en hausse", "en baisse"]),
            "performance": random.choice(["en amélioration", "stable", "en baisse"]),
        }
    }

if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)
