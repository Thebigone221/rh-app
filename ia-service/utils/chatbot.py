import re


class ChatbotRH:
    def __init__(self):
        self.intents = {
            r'\bcong[ée]|vacances|repos|absence': self._reponse_conges,
            r'\bsalaire|paie|paye|salaire|prime|rémunération': self._reponse_paie,
            r'\bembauche|recrutement|offre|poste|recruter': self._reponse_recrutement,
            r'\bformati[oô]|formation|apprentissage|cours': self._reponse_formation,
            r'\b[ée]valuati[oô]|performance|note|notation': self._reponse_evaluation,
            r'\bcontrat|CDI|CDD|stage|freelance': self._reponse_contrat,
            r'\bsolde|conge restant|jours restants': self._reponse_solde,
            r'\bturnover|départ|démission|roulement': self._reponse_turnover,
            r'\bpredicti[oô]|ia|intelligence|artificielle|ml': self._reponse_ia,
        }

    def respond(self, message: str, contexte: str = None) -> dict:
        message_lower = message.lower().strip()

        for pattern, handler in self.intents.items():
            if re.search(pattern, message_lower):
                reponse = handler()
                return {
                    "reponse": reponse,
                    "intention": handler.__name__.replace('_reponse_', ''),
                    "confiance": round(0.85 + hash(message) % 15 / 100, 2),
                }

        return {
            "reponse": self._reponse_generale(),
            "intention": "general",
            "confiance": 0.7,
        }

    def _reponse_conges(self):
        return (
            "🗓️ **Gestion des Congés**\n\n"
            "Pour faire une demande de congé :\n"
            "1. Connectez-vous à l'application RH\n"
            "2. Allez dans la section 'Congés'\n"
            "3. Cliquez sur 'Nouvelle demande'\n"
            "4. Choisissez le type (annuel, maladie, etc.)\n"
            "5. Sélectionnez les dates\n\n"
            "✅ Votre manager sera notifié automatiquement.\n"
            "📊 Vous pouvez suivre l'état de votre demande en temps réel."
        )

    def _reponse_paie(self):
        return (
            "💰 **Informations Salariales**\n\n"
            "Pour consulter vos informations de paie :\n"
            "- Votre bulletin de paie est disponible dans votre espace\n"
            "- Rubrique 'Salaire' dans votre profil employé\n\n"
            "En cas de question sur votre rémunération, contactez le service RH."
        )

    def _reponse_recrutement(self):
        return (
            "👥 **Processus de Recrutement**\n\n"
            "Notre processus intelligent comprend :\n"
            "1. 📝 Publication de l'offre d'emploi\n"
            "2. 📄 Réception et analyse des CV\n"
            "3. 🤖 Présélection par IA (matching CV-Offre)\n"
            "4. 🎯 Entretiens avec les candidats présélectionnés\n"
            "5. ✅ Décision finale et onboarding\n\n"
            "Le matching IA analyse automatiquement la compatibilité des CV avec les offres."
        )

    def _reponse_formation(self):
        return (
            "📚 **Catalogue de Formations**\n\n"
            "Le plan de développement des compétences est consultable dans l'espace RH.\n\n"
            "Pour proposer une formation :\n"
            "1. Consultez le catalogue disponible\n"
            "2. Soumettez votre demande à votre manager\n"
            "3. Le service RH valide et planifie"
        )

    def _reponse_evaluation(self):
        return (
            "📊 **Évaluations de Performance**\n\n"
            "Les évaluations ont lieu trimestriellement.\n\n"
            "Votre historique d'évaluations est disponible :\n"
            "- Accédez à votre profil employé\n"
            "- Consultez l'onglet 'Évaluations'\n\n"
            "Le score de performance alimente les prédictions IA."
        )

    def _reponse_contrat(self):
        return (
            "📋 **Informations Contractuelles**\n\n"
            "Votre contrat est disponible dans votre espace personnel.\n\n"
            "Types de contrats gérés :\n"
            "- CDI (Contrat à Durée Indéterminée)\n"
            "- CDD (Contrat à Durée Déterminée)\n"
            "- Stage\n"
            "- Freelance\n\n"
            "Pour toute modification, contactez le service RH."
        )

    def _reponse_solde(self):
        return (
            "📅 **Solde de Congés**\n\n"
            "Votre solde de congés est consultable :\n"
            "- Dans votre profil employé > rubrique Congés\n"
            "- Onglet 'Mon solde'\n\n"
            "Le nombre de jours restants est mis à jour après chaque validation."
        )

    def _reponse_turnover(self):
        return (
            "📈 **Analyse du Turnover**\n\n"
            "Notre système IA analyse en continu les risques de turnover.\n\n"
            "Facteurs analysés :\n"
            "- Ancienneté dans le poste\n"
            "- Évaluations de performance\n"
            "- Salaire et avantages\n"
            "- Engagement et satisfaction\n\n"
            "Des alertes sont générées automatiquement pour les profils à risque élevé."
        )

    def _reponse_ia(self):
        return (
            "🤖 **Service IA RH - Sonatel**\n\n"
            "Fonctionnalités IA disponibles :\n\n"
            "1. 🔮 **Prédiction de Turnover**\n"
            "   Anticipe les départs potentiels\n\n"
            "2. ⭐ **Prédiction de Performance**\n"
            "   Projette la performance future\n\n"
            "3. 📄 **Matching CV-Offre**\n"
            "   Analyse automatique des candidatures\n\n"
            "4. 💬 **Chatbot RH**\n"
            "   Assistance 24/7 (vous êtes ici !)"
        )

    def _reponse_generale(self):
        return (
            "Bonjour ! 👋\n\n"
            "Je suis **l'assistant RH intelligent** de Sonatel.\n\n"
            "Je peux vous aider avec :\n"
            "🔹 Congés et absences\n"
            "🔹 Salaire et paie\n"
            "🔹 Recrutement\n"
            "🔹 Formations\n"
            "🔹 Évaluations\n"
            "🔹 Contrats\n"
            "🔹 Prédictions IA\n\n"
            "Posez-moi une question en langage naturel !"
        )
