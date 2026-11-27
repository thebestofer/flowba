<?php
// ===================================================================
//  Studio 3D Flowba : réglages privés
//  Placez ce fichier HORS du dossier public (voir LISEZMOI).
// ===================================================================
return [
    // Clé API Anthropic (console.anthropic.com > API Keys).
    // Sert seulement à analyser les photos d'inspiration. Laissez vide pour désactiver.
    'anthropic_api_key' => '',

    // Modèle utilisé pour l'analyse des photos.
    'model' => 'claude-sonnet-5-5',

    // Nombre maximum d'analyses de photo par client et par jour (contrôle des coûts).
    'analyses_par_jour' => 30,

    // Nombre d'appareils permis par code si le client n'a pas sa propre valeur.
    'appareils_par_defaut' => 2,

    // Codes d'accès : un code par client.
    //   'actif'      => false coupe l'accès tout de suite.
    //   'appareils'  => 1 ou 2 : nombre de téléphones / ordinateurs permis pour ce code.
    //   'entreprise' s'affiche automatiquement dans les images et vidéos du client.
    // Pour libérer les appareils d'un client (nouveau téléphone), supprimez le fichier
    // studio-3d/data/appareils-CODE.json (ex. appareils-ABQ-2026.json).
    'clients' => [
        'ABQ-2026'    => ['entreprise' => 'ABQ Construction', 'actif' => true, 'appareils' => 2],
        'DEMO-FLOWBA' => ['entreprise' => '',                 'actif' => true, 'appareils' => 1],
    ],
];
