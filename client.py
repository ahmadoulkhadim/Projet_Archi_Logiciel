#!/usr/bin/env python3
# ============================================================
#  client.py — Application Python cliente SOAP
#  Gestion des utilisateurs via le service web SOAP
#
#  Prérequis : pip install zeep
#  Lancement  : python client.py
# ============================================================

import sys
import hashlib

# URL du service SOAP (adapter si nécessaire)
SOAP_URL = "http://localhost/projet_al/soap_server.php"

# ── Connexion au service SOAP ─────────────────────────────────
def get_client():
    try:
        return Client(
            wsdl=None,
            # Mode non-WSDL : on appelle directement les méthodes
        )
    except Exception as e:
        print(f"Erreur connexion SOAP : {e}")
        sys.exit(1)


# ── Appel SOAP générique (sans WSDL) ─────────────────────────
import requests
from xml.etree import ElementTree as ET

def appel_soap(methode: str, params: dict) -> dict:
    """Envoie une requête SOAP et retourne la réponse parsée."""

    # Construire le corps XML de la requête
    corps_params = ""
    for cle, val in params.items():
        corps_params += f"<{cle}>{val}</{cle}>"

    envelope = f"""<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope
    xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"
    xmlns:ns="http://localhost/projet_al/soap_server.php">
    <soapenv:Header/>
    <soapenv:Body>
        <ns:{methode}>
            {corps_params}
        </ns:{methode}>
    </soapenv:Body>
</soapenv:Envelope>"""

    headers = {
        "Content-Type": "text/xml; charset=utf-8",
        "SOAPAction": methode
    }

    try:
        reponse = requests.post(SOAP_URL, data=envelope.encode('utf-8'), headers=headers, timeout=10)
        return {'statut': reponse.status_code, 'corps': reponse.text}
    except requests.exceptions.ConnectionError:
        return {'erreur': f"Impossible de joindre {SOAP_URL}\nVérifiez que XAMPP est lancé."}
    except Exception as e:
        return {'erreur': str(e)}


def extraire_map(xml_text: str) -> dict:
    """
    Parse la réponse SOAP au format Map (key/value).
    Exemple : <item><key>succes</key><value>true</value></item>
    """
    result = {}
    try:
        root = ET.fromstring(xml_text)
        for item in root.iter('item'):
            key_el = None
            val_el = None
            for child in item:
                tag = child.tag.split('}')[-1].lower()
                if tag == 'key':
                    key_el = child.text
                elif tag == 'value':
                    val_el = child.text
            if key_el is not None:
                result[key_el] = val_el or ''
    except Exception:
        pass
    return result


def extraire_valeur(xml_text: str, balise: str) -> str:
    """Extrait une valeur depuis la Map SOAP."""
    return extraire_map(xml_text).get(balise, '')


def extraire_succes(xml_text: str) -> bool:
    val = extraire_valeur(xml_text, 'succes')
    return val.lower() in ('true', '1')


# ════════════════════════════════════════════════════════════
#  ÉTAPE 1 — Authentification
# ════════════════════════════════════════════════════════════

def authentifier() -> tuple:
    """Demande login/mdp et vérifie via SOAP. Retourne (login, role, jeton)"""
    print("\n" + "═"*50)
    print("   MGLSI NEWS — Application d'administration")
    print("═"*50)
    print("\nConnexion requise pour accéder à la gestion des utilisateurs.\n")

    for tentative in range(3):
        login = input("  Login    : ").strip()
        mdp   = input("  Mot de passe : ").strip()

        mdp_hash = hashlib.sha256(mdp.encode('utf-8')).hexdigest()
        reponse = appel_soap('authentifier', {'login': login, 'motDePasse': mdp_hash})

        if 'erreur' in reponse:
            print(f"\n❌ {reponse['erreur']}")
            sys.exit(1)

        succes = extraire_succes(reponse['corps'])
        role   = extraire_valeur(reponse['corps'], 'role')

        if succes:
            if role != 'admin':
                print(f"\n⛔ Accès refusé. Votre rôle est '{role}'.")
                print("   Seuls les administrateurs peuvent gérer les utilisateurs.")
                sys.exit(0)
            print(f"\n✅ Connexion réussie ! Rôle : {role}")
            return login, role
        else:
            restantes = 2 - tentative
            if restantes > 0:
                print(f"  ❌ Identifiants incorrects. {restantes} tentative(s) restante(s).\n")
            else:
                print("\n❌ Trop de tentatives. Au revoir.")
                sys.exit(0)

    return '', ''


# ════════════════════════════════════════════════════════════
#  ÉTAPE 2 — Menu principal
# ════════════════════════════════════════════════════════════

def afficher_menu():
    print("\n" + "─"*50)
    print("  GESTION DES UTILISATEURS")
    print("─"*50)
    print("  1. Lister tous les utilisateurs")
    print("  2. Ajouter un utilisateur")
    print("  3. Modifier un utilisateur")
    print("  4. Supprimer un utilisateur")
    print("  0. Quitter")
    print("─"*50)
    return input("  Votre choix : ").strip()


# ════════════════════════════════════════════════════════════
#  FONCTIONS CRUD
# ════════════════════════════════════════════════════════════

def demander_jeton() -> str:
    print("\n💡 Un jeton SOAP est requis (générez-en un depuis admin.php → Jetons SOAP)")
    return input("  Jeton : ").strip()


def lister_users(jeton: str):
    print("\n📋 Récupération des utilisateurs…")
    reponse = appel_soap('listerUsers', {'jeton': jeton})

    if 'erreur' in reponse:
        print(f"❌ {reponse['erreur']}")
        return

    # Parser la réponse XML — format Map imbriqué
    try:
        root = ET.fromstring(reponse['corps'])
        users = []

        # Chaque utilisateur est un <item> contenant lui-même des <item> key/value
        for item in root.iter('item'):
            # Vérifier si cet item contient des sous-items (= un utilisateur)
            sous_items = list(item.findall('.//{*}item')) or list(item.findall('.//item'))
            if sous_items:
                u = {}
                for si in sous_items:
                    k, v = None, None
                    for child in si:
                        tag = child.tag.split('}')[-1].lower()
                        if tag == 'key':   k = child.text
                        if tag == 'value': v = child.text or ''
                    if k:
                        u[k] = v
                if u and 'login' in u:
                    users.append(u)

        # Si pas trouvé avec sous-items, essayer format plat
        if not users:
            m = extraire_map(reponse['corps'])
            if 'message' in m:
                print(f"  ❌ {m['message']}")
                return
            print("  Aucun utilisateur trouvé (vérifiez votre jeton).")
            return

        print(f"\n  {'#':<5} {'Login':<20} {'Rôle':<12}")
        print("  " + "-"*37)
        for u in users:
            print(f"  {u.get('id','?'):<5} {u.get('login','?'):<20} {u.get('role','?'):<12}")

    except Exception as e:
        print(f"  Erreur de parsing : {e}")
        print(f"  Réponse brute : {reponse['corps'][:400]}")


def ajouter_user(jeton: str):
    print("\n➕ Ajouter un utilisateur")
    login = input("  Login       : ").strip()
    mdp   = input("  Mot de passe: ").strip()
    print("  Rôles disponibles : visiteur / editeur / admin")
    role  = input("  Rôle        : ").strip()

    reponse = appel_soap('ajouterUser', {
        'jeton': jeton, 'login': login, 'motDePasse': mdp, 'role': role
    })

    if 'erreur' in reponse:
        print(f"❌ {reponse['erreur']}")
    else:
        msg = extraire_valeur(reponse['corps'], 'message')
        succes = extraire_succes(reponse['corps'])
        print(f"  {'✅' if succes else '❌'} {msg}")


def modifier_user(jeton: str):
    print("\n✏️  Modifier un utilisateur")
    lister_users(jeton)
    uid   = input("\n  ID de l'utilisateur à modifier : ").strip()
    login = input("  Nouveau login                  : ").strip()
    mdp   = input("  Nouveau mot de passe (vide = inchangé) : ").strip()
    role  = input("  Nouveau rôle (visiteur/editeur/admin)  : ").strip()

    reponse = appel_soap('modifierUser', {
        'jeton': jeton, 'id': uid,
        'login': login, 'motDePasse': mdp, 'role': role
    })

    if 'erreur' in reponse:
        print(f"❌ {reponse['erreur']}")
    else:
        msg = extraire_valeur(reponse['corps'], 'message')
        succes = extraire_succes(reponse['corps'])
        print(f"  {'✅' if succes else '❌'} {msg}")


def supprimer_user(jeton: str):
    print("\n🗑️  Supprimer un utilisateur")
    lister_users(jeton)
    uid = input("\n  ID de l'utilisateur à supprimer : ").strip()
    confirm = input(f"  ⚠️  Confirmer la suppression de l'utilisateur #{uid} ? (oui/non) : ").strip()

    if confirm.lower() != 'oui':
        print("  Annulé.")
        return

    reponse = appel_soap('supprimerUser', {'jeton': jeton, 'id': uid})

    if 'erreur' in reponse:
        print(f"❌ {reponse['erreur']}")
    else:
        msg = extraire_valeur(reponse['corps'], 'message')
        succes = extraire_succes(reponse['corps'])
        print(f"  {'✅' if succes else '❌'} {msg}")


# ════════════════════════════════════════════════════════════
#  POINT D'ENTRÉE
# ════════════════════════════════════════════════════════════

if __name__ == '__main__':

    # 1. Authentification
    login, role = authentifier()

    # 2. Demander le jeton SOAP une seule fois
    jeton = demander_jeton()

    # 3. Boucle menu
    while True:
        choix = afficher_menu()

        if choix == '1':
            lister_users(jeton)
        elif choix == '2':
            ajouter_user(jeton)
        elif choix == '3':
            modifier_user(jeton)
        elif choix == '4':
            supprimer_user(jeton)
        elif choix == '0':
            print("\n👋 Au revoir !\n")
            break
        else:
            print("  ⚠️  Choix invalide, réessayez.")
