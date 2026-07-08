import numpy as np
from sklearn.ensemble import RandomForestRegressor, RandomForestClassifier
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity
import joblib
import os
import random

class TurnoverPredictor:
    def __init__(self):
        self.model = None
        self._load_or_init()

    def _load_or_init(self):
        model_path = os.path.join(os.path.dirname(__file__), 'turnover_model.pkl')
        if os.path.exists(model_path):
            self.model = joblib.load(model_path)
        else:
            self.model = RandomForestRegressor(n_estimators=100, random_state=42)
            X_train = np.random.rand(100, 5)
            y_train = np.random.rand(100)
            self.model.fit(X_train, y_train)
            joblib.dump(self.model, model_path)

    def predict(self, anciennete=None, salaire=None, age=None,
                evaluations_precedentes=None, departement=None):
        features = np.array([[
            age or 35,
            anciennete or 3,
            salaire or 500000 if salaire is None else salaire,
            np.mean(evaluations_precedentes) if evaluations_precedentes else 7,
            hash(departement or 'default') % 10,
        ]])
        score = float(self.model.predict(features)[0])
        score = max(0, min(1, score))

        facteurs = []
        if anciennete and anciennete < 2:
            facteurs.append("Faible ancienneté (< 2 ans)")
            score = min(score + 0.15, 1.0)
        if salaire and salaire < 300000:
            facteurs.append("Salaire inférieur à la moyenne")
            score = min(score + 0.1, 1.0)
        if evaluations_precedentes and np.mean(evaluations_precedentes) < 5:
            facteurs.append("Évaluations en dessous de la moyenne")
            score = min(score + 0.1, 1.0)
        if not facteurs:
            facteurs.append("Profil stable")

        return {
            "score_turnover": round(score, 2),
            "niveau_risque": "élevé" if score > 0.7 else "moyen" if score > 0.4 else "faible",
            "facteurs_risque": facteurs,
            "recommandations": self._generate_recommendations(score),
        }

    def _generate_recommendations(self, score):
        if score > 0.7:
            return [
                "Plan de rétention urgent",
                "Augmentation salariale",
                "Entretien de départ préventif",
                "Nouvelles responsabilités",
            ]
        elif score > 0.4:
            return [
                "Plan de développement de carrière",
                "Feedback régulier",
                "Programme de mentorat",
            ]
        return ["Continuer le suivi régulier", "Maintenir la motivation"]


class PerformancePredictor:
    def __init__(self):
        self.model = None
        self._load_or_init()

    def _load_or_init(self):
        model_path = os.path.join(os.path.dirname(__file__), 'performance_model.pkl')
        if os.path.exists(model_path):
            self.model = joblib.load(model_path)
        else:
            self.model = RandomForestRegressor(n_estimators=100, random_state=42)
            X_train = np.random.rand(100, 3)
            y_train = np.random.rand(100)
            self.model.fit(X_train, y_train)
            joblib.dump(self.model, model_path)

    def predict(self, evaluations_anterieures=None, competences=None):
        avg_eval = np.mean(evaluations_anterieures) if evaluations_anterieures else 7
        nb_competences = len(competences) if competences else 3
        assiduite = random.uniform(0.6, 1.0)

        features = np.array([[avg_eval, nb_competences, assiduite]])
        score = float(self.model.predict(features)[0])
        score = max(0, min(1, score))

        return {
            "score_performance_predit": round(score, 2),
            "niveau": "excellent" if score > 0.8 else "bon" if score > 0.6 else "à améliorer",
            "suggestions": self._generate_suggestions(score),
        }

    def _generate_suggestions(self, score):
        if score < 0.5:
            return ["Plan d'amélioration personnalisé", "Formation intensive", "Mentorat renforcé"]
        elif score < 0.7:
            return ["Formation continue", "Objectifs semestriels", "Feedback 360"]
        return ["Programme de développement avancé", "Projets transverses"]


class CVMatchingService:
    def __init__(self):
        self.vectorizer = TfidfVectorizer(stop_words='french')

    def match(self, cv_text, offre_description, competences_requises):
        documents = [cv_text, offre_description]
        tfidf_matrix = self.vectorizer.fit_transform(documents)
        similarity = cosine_similarity(tfidf_matrix[0:1], tfidf_matrix[1:2])[0][0]

        cv_lower = cv_text.lower()
        trouvees = []
        manquantes = []
        for comp in competences_requises:
            if comp.lower() in cv_lower:
                trouvees.append(comp)
            else:
                manquantes.append(comp)

        total = len(competences_requises) or 1
        score_competences = len(trouvees) / total
        score_final = round((similarity * 0.4 + score_competences * 0.6), 2)

        return {
            "score_matching": score_final,
            "similarite_texte": round(float(similarity), 2),
            "competences_trouvees": trouvees,
            "competences_manquantes": manquantes,
            "niveau_recommandation": "fort" if score_final > 0.7 else "moyen" if score_final > 0.4 else "faible",
            "analyse_globale": (
                "Profil très bien adapté au poste" if score_final > 0.7
                else "Profil partiellement adapté, quelques compétences à développer"
                if score_final > 0.4
                else "Profil insuffisamment adapté aux exigences du poste"
            ),
        }
