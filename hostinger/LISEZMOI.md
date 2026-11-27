# Studio 3D Flowba : installation sur Hostinger

Résultat : vos clients vont sur **https://3d.flowba.io**, entrent leur code d'accès et utilisent le Studio. Aucune mention de Claude, aucun compte à créer.

## 1. Créer le sous-domaine (hPanel)
1. hPanel > **Sites web** > flowba.io > **Domaines** > **Sous-domaines**.
2. Nom : `3d`. Dossier proposé : `public_html/3d` (gardez-le). Cliquez **Créer**.

## 2. Envoyer les fichiers
1. hPanel > **Gestionnaire de fichiers**. Ouvrez le dossier du sous-domaine (`public_html/3d`).
2. Téléversez `studio-3d.zip` dans ce dossier, clic droit > **Extraire** (ici même). Le fichier `index.php` doit se trouver directement dans `public_html/3d`. Supprimez ensuite le zip.
3. Téléversez `flowba-studio-config.php` **dans le dossier au-dessus de public_html** (le dossier de base du compte, `domains/flowba.io/` ou celui qui contient `public_html`). Ainsi, personne ne peut le lire sur Internet.

## 3. Régler les codes d'accès
Ouvrez `flowba-studio-config.php` (clic droit > Modifier) :
- Un code par client dans `'clients'`. Exemple : `'TREMBLAY-24' => ['entreprise' => 'Rénovations Tremblay', 'actif' => true, 'appareils' => 1],`
- **Couper l'accès** : `'actif' => false`, puis Enregistrer. Effet immédiat, même si le client est déjà connecté.
- **Nombre d'appareils** : `'appareils' => 1` (un seul téléphone ou ordinateur) ou `2`. Le premier ou les deux premiers appareils qui entrent le code sont retenus ; un 3e appareil reçoit « Ce code est déjà utilisé sur 2 appareils. Contactez Flowba. »
- **Le client change de téléphone** : supprimez le fichier `public_html/3d/data/appareils-CODE.json` (ex. `appareils-TREMBLAY-24.json`). Ses places sont libérées et il se reconnecte sur le nouvel appareil. Vous pouvez aussi ouvrir ce fichier pour voir ses appareils (ex. « iPhone, Safari », date d'ajout, dernière visite).
- Note : un autre navigateur, ou un navigateur en mode privé, compte comme un nouvel appareil. Effacer l'historique du navigateur aussi.

## 4. Analyse des photos d'inspiration (facultatif)
- Créez une clé sur console.anthropic.com > API Keys, ajoutez un mode de paiement, et collez la clé dans `'anthropic_api_key'`.
- Coût indicatif : quelques sous par photo analysée. `'analyses_par_jour' => 30` limite le nombre par client et par jour.
- Sans clé, la fonction marche quand même : l'app reprend les couleurs de la photo automatiquement (moins précis, pas de liste de produits).

## 5. Activer le HTTPS
hPanel > **Sécurité** > **SSL** > installez le certificat gratuit pour `3d.flowba.io` (peut prendre jusqu'à 30 min).

## 6. Tester
1. Ouvrez https://3d.flowba.io : la page « Code d'accès » s'affiche.
2. Entrez `DEMO-FLOWBA` (1 appareil) : le Studio s'ouvre.
3. Vérifiez que https://3d.flowba.io/app.html et https://3d.flowba.io/data/ sont **refusés** (erreur 403). Si ce n'est pas le cas, écrivez-moi.

PHP 8.0 ou plus requis (par défaut chez Hostinger).
