<?php
/**
 * Générateur automatique de la page Politique de confidentialité WordPress.
 *
 * Lit les informations client depuis les options du thème et les services actifs
 * depuis la configuration Tarteaucitron, puis génère le HTML complet et l'écrit
 * directement dans la page de confidentialité native de WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Mapping service Tarteaucitron => [nom affiché, URL politique de confidentialité]
 */
function kdcom_legal_service_map() {
    return array(
        'googleanalytics'   => array( 'Google Analytics (GA4)',  'https://policies.google.com/privacy?hl=fr' ),
        'googletagmanager'  => array( 'Google Tag Manager',      'https://policies.google.com/privacy?hl=fr' ),
        'googleads'         => array( 'Google Ads',              'https://policies.google.com/privacy?hl=fr' ),
        'googlemaps'        => array( 'Google Maps',             'https://policies.google.com/privacy?hl=fr' ),
        'googlefonts'       => array( 'Google Fonts',            'https://policies.google.com/privacy?hl=fr' ),
        'recaptcha'         => array( 'Google reCAPTCHA',        'https://policies.google.com/privacy?hl=fr' ),
        'facebookpixel'     => array( 'Facebook Pixel',          'https://www.facebook.com/privacy/policy/' ),
        'facebook'          => array( 'Facebook',                'https://www.facebook.com/privacy/policy/' ),
        'facebookpost'      => array( 'Facebook (post intégré)', 'https://www.facebook.com/privacy/policy/' ),
        'instagram'         => array( 'Instagram',               'https://help.instagram.com/519522125107875' ),
        'youtube'           => array( 'YouTube',                 'https://policies.google.com/privacy?hl=fr' ),
        'vimeo'             => array( 'Vimeo',                   'https://vimeo.com/privacy' ),
        'dailymotion'       => array( 'Dailymotion',             'https://www.dailymotion.com/legal/privacy' ),
        'twitter'           => array( 'X (Twitter)',             'https://twitter.com/fr/privacy' ),
        'twitterembed'      => array( 'X (Twitter) — carte',     'https://twitter.com/fr/privacy' ),
        'twittertimeline'   => array( 'X (Twitter) — timeline',  'https://twitter.com/fr/privacy' ),
        'linkedin'          => array( 'LinkedIn',                'https://www.linkedin.com/legal/privacy-policy' ),
        'tiktokvideo'       => array( 'TikTok',                  'https://www.tiktok.com/legal/privacy-policy' ),
        'soundcloud'        => array( 'SoundCloud',              'https://soundcloud.com/pages/privacy' ),
        'spotify'           => array( 'Spotify',                 'https://www.spotify.com/legal/privacy-policy/' ),
        'deezer'            => array( 'Deezer',                  'https://www.deezer.com/legal/privacy-policy' ),
        'mixcloud'          => array( 'Mixcloud',                'https://www.mixcloud.com/privacy/' ),
        'ausha'             => array( 'Ausha',                   'https://www.ausha.co/privacy-policy' ),
        'bandcamp'          => array( 'Bandcamp',                'https://bandcamp.com/privacy_policy' ),
        'twitch'            => array( 'Twitch',                  'https://www.twitch.tv/p/legal/privacy-policy/' ),
        'slideshare'        => array( 'SlideShare',              'https://www.slideshare.net/privacy' ),
        'calameo'           => array( 'Calameo',                 'https://fr.calameo.com/legal/privacy' ),
        'genially'          => array( 'Genially',                'https://genial.ly/legal/privacy-policy/' ),
        'playplay'          => array( 'PlayPlay',                'https://playplay.com/privacy-policy/' ),
        'matomo'            => array( 'Matomo',                  'https://matomo.org/privacy/' ),
        'openstreetmap'     => array( 'OpenStreetMap',           'https://wiki.osmfoundation.org/wiki/Privacy_Policy' ),
        'intercom'          => array( 'Intercom',                'https://www.intercom.com/legal/privacy' ),
        'crisp'             => array( 'Crisp',                   'https://crisp.chat/fr/legal/privacy/' ),
        'stripe'            => array( 'Stripe',                  'https://stripe.com/fr/privacy' ),
    );
}

/**
 * Récupère la liste des services Tarteaucitron actifs avec leurs références légales.
 *
 * @return array Tableau de [ 'id' => ..., 'name' => ..., 'privacy_url' => ... ]
 */
function kdcom_get_active_legal_services() {
    $tac_options = get_option( 'kd_tarteaucitron_settings', array() );
    $active_services = array();
    $map = kdcom_legal_service_map();

    if ( empty( $tac_options['services'] ) || ! is_array( $tac_options['services'] ) ) {
        return $active_services;
    }

    foreach ( $tac_options['services'] as $service_id => $config ) {
        if ( empty( $config['enabled'] ) ) {
            continue;
        }
        if ( isset( $map[ $service_id ] ) ) {
            $active_services[] = array(
                'id'          => $service_id,
                'name'        => $map[ $service_id ][0],
                'privacy_url' => $map[ $service_id ][1],
            );
        } else {
            // Service inconnu : l'inclure avec un nom générique
            $active_services[] = array(
                'id'          => $service_id,
                'name'        => ucfirst( $service_id ),
                'privacy_url' => '',
            );
        }
    }

    return $active_services;
}

/**
 * Génère le HTML de la section "Tierces parties" à partir des services actifs.
 */
function kdcom_generate_third_party_section() {
    $services = kdcom_get_active_legal_services();

    if ( empty( $services ) ) {
        return '';
    }

    $html = '<h3 class="wp-block-heading">Tierces parties</h3>' . "\n";
    $html .= '<p class="wp-block-paragraph">Nous utilisons les services tiers suivants, soumis à leurs propres politiques de confidentialité :</p>' . "\n";
    $html .= '<ul class="wp-block-list">' . "\n";

    foreach ( $services as $service ) {
        $name = esc_html( $service['name'] );
        if ( ! empty( $service['privacy_url'] ) ) {
            $url  = esc_url( $service['privacy_url'] );
            $html .= '<li><strong>' . $name . '</strong> — Politique de confidentialité : <a href="' . $url . '">' . $url . '</a></li>' . "\n";
        } else {
            $html .= '<li><strong>' . $name . '</strong></li>' . "\n";
        }
    }

    $html .= '</ul>' . "\n";
    return $html;
}

/**
 * Génère le HTML complet de la politique de confidentialité et l'écrit dans la page WP native.
 *
 * @return array Résultat : [ 'success' => bool, 'message' => string, 'page_id' => int ]
 */
function kdcom_generate_privacy_page() {
    // --- Récupération des infos client ---
    $nom_site       = get_option( 'legal_nom_site', get_bloginfo( 'name' ) );
    $url_site       = get_option( 'legal_url_site', home_url( '/' ) );
    $proprietaire   = get_option( 'legal_proprietaire', '' );
    $adresse        = get_option( 'legal_adresse', '' );
    $resp_pub       = get_option( 'legal_responsable_publication', '' );
    $email          = get_option( 'legal_email', get_option( 'admin_email', '' ) );
    $webmaster      = get_option( 'legal_webmaster', '' );
    $hebergeur      = get_option( 'legal_hebergeur', '' );
    $dpo            = get_option( 'legal_dpo', '' );
    $ville_tribunal = get_option( 'legal_ville_tribunal', '' );
    $formulaires    = get_option( 'legal_formulaires', 'Les formulaires de contact.' );
    $duree          = get_option( 'legal_duree_conservation', '30 jours' );

    // --- Échappement pour le HTML ---
    $e_nom       = esc_html( $nom_site );
    $e_url       = esc_url( $url_site );
    $e_url_link  = '<a href="' . $e_url . '">' . $e_url . '</a>';
    $e_prop      = esc_html( $proprietaire );
    $e_adresse   = nl2br( esc_html( $adresse ) );
    $e_resp      = esc_html( $resp_pub );
    $e_email     = esc_html( $email );
    $e_web       = esc_html( $webmaster );
    $e_host      = esc_html( $hebergeur );
    $e_dpo       = esc_html( $dpo );
    $e_ville     = esc_html( $ville_tribunal );
    $e_forms     = esc_html( $formulaires );
    $e_duree     = esc_html( $duree );

    // --- Section tierces parties (depuis Tarteaucitron) ---
    $third_party_html = kdcom_generate_third_party_section();

    // --- Construction du HTML complet ---
    $html = '';

    // Définitions
    $html .= '<h2 class="wp-block-heading">Définitions</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph"><strong>Client :</strong>&nbsp;tout professionnel ou personne physique capable au sens des articles 1123 et suivants du Code civil, ou personne morale, qui visite le Site objet des présentes conditions générales.<br><strong>Prestations et Services :</strong>&nbsp;' . $e_url_link . '&nbsp;met à disposition des Clients :</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph"><strong>Contenu :</strong>&nbsp;Ensemble des éléments constituants l’information présente sur le Site, notamment textes – images – vidéos.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph"><strong>Informations clients :</strong>&nbsp;Ci après dénommé « Information (s) » qui correspondent à l’ensemble des données personnelles susceptibles d’être détenues par&nbsp;' . $e_url_link . '&nbsp;pour la gestion de votre compte, de la gestion de la relation client et à des fins d’analyses et de statistiques.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph"><strong>Utilisateur :</strong>&nbsp;Internaute se connectant, utilisant le site susnommé.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph"><strong>Informations personnelles :</strong>&nbsp;« Les informations qui permettent, sous quelque forme que ce soit, directement ou non, l&rsquo;identification des personnes physiques auxquelles elles s&rsquo;appliquent » (article 4 de la loi n° 78-17 du 6 janvier 1978).</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Les termes « données à caractère personnel », « personne concernée », « sous traitant » et « données sensibles » ont le sens défini par le Règlement Général sur la Protection des Données (RGPD : n° 2016-679)</p>' . "\n\n";

    // 1. Présentation du site
    $html .= '<h2 class="wp-block-heading">1. Présentation du site internet.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">En vertu de l&rsquo;article 6 de la loi n° 2004-575 du 21 juin 2004 pour la confiance dans l&rsquo;économie numérique, il est précisé aux utilisateurs du site internet&nbsp;' . $e_url_link . '&nbsp;l&rsquo;identité des différents intervenants dans le cadre de sa réalisation et de son suivi :</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph"><strong>Propriétaire</strong>&nbsp;: ' . $e_prop . ' – ' . $e_adresse . '<br>';
    $html .= '<strong>Responsable publication</strong>&nbsp;: ' . $e_resp . ' – ' . $e_email . '<br>';
    $html .= 'Le responsable publication est une personne physique ou une personne morale.<br>';
    if ( $e_web ) {
        $html .= '<strong>Webmaster</strong>&nbsp;: ' . $e_web . '<br>';
    }
    if ( $e_host ) {
        $html .= '<strong>Hébergeur</strong>&nbsp;: ' . $e_host . '<br>';
    }
    if ( $e_dpo ) {
        $html .= '<strong>Délégué à la protection des données</strong>&nbsp;: ' . $e_dpo . ' – ' . $e_email . '</p>' . "\n\n";
    } else {
        $html .= '</p>' . "\n\n";
    }

    // 2. CGU
    $html .= '<h2 class="wp-block-heading">2. Conditions générales d’utilisation du site et des services proposés.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le Site constitue une œuvre de l’esprit protégée par les dispositions du Code de la Propriété Intellectuelle et des Réglementations Internationales applicables. Le Client ne peut en aucune manière réutiliser, céder ou exploiter pour son propre compte tout ou partie des éléments ou travaux du Site.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">L’utilisation du site&nbsp;' . $e_url_link . '&nbsp;implique l’acceptation pleine et entière des conditions générales d’utilisation ci-après décrites. Ces conditions d’utilisation sont susceptibles d’être modifiées ou complétées à tout moment, les utilisateurs du site&nbsp;' . $e_url_link . '&nbsp;sont donc invités à les consulter de manière régulière.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Ce site internet est normalement accessible à tout moment aux utilisateurs. Une interruption pour raison de maintenance technique peut être toutefois décidée par&nbsp;' . $e_url_link . ', qui s’efforcera alors de communiquer préalablement aux utilisateurs les dates et heures de l’intervention. Le site web&nbsp;' . $e_url_link . '&nbsp;est mis à jour régulièrement par&nbsp;' . $e_url_link . '&nbsp;responsable. De la même façon, les mentions légales peuvent être modifiées à tout moment : elles s’imposent néanmoins à l’utilisateur qui est invité à s’y référer le plus souvent possible afin d’en prendre connaissance.</p>' . "\n\n";

    // 3. Description des services
    $html .= '<h2 class="wp-block-heading">3. Description des services fournis.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le site internet&nbsp;' . $e_url_link . '&nbsp;a pour objet de fournir une information concernant l’ensemble des activités de la société.&nbsp;' . $e_url_link . '&nbsp;s’efforce de fournir sur le site&nbsp;' . $e_url_link . '&nbsp;des informations aussi précises que possible. Toutefois, il ne pourra être tenu responsable des oublis, des inexactitudes et des carences dans la mise à jour, qu’elles soient de son fait ou du fait des tiers partenaires qui lui fournissent ces informations.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Toutes les informations indiquées sur le site&nbsp;' . $e_url_link . '&nbsp;sont données à titre indicatif, et sont susceptibles d’évoluer. Par ailleurs, les renseignements figurant sur le site&nbsp;' . $e_url_link . '&nbsp;ne sont pas exhaustifs. Ils sont donnés sous réserve de modifications ayant été apportées depuis leur mise en ligne.</p>' . "\n\n";

    // 4. Limitations contractuelles données techniques
    $html .= '<h2 class="wp-block-heading">4. Limitations contractuelles sur les données techniques.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le site utilise la technologie JavaScript. Le site Internet ne pourra être tenu responsable de dommages matériels liés à l’utilisation du site. De plus, l’utilisateur du site s’engage à accéder au site en utilisant un matériel récent, ne contenant pas de virus et avec un navigateur de dernière génération mis-à-jour. Le site&nbsp;' . $e_url_link . '&nbsp;est hébergé chez un prestataire sur le territoire de l’Union Européenne conformément aux dispositions du Règlement Général sur la Protection des Données (RGPD : n° 2016-679)</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">L’objectif est d’apporter une prestation qui assure le meilleur taux d’accessibilité. L’hébergeur assure la continuité de son service 24 Heures sur 24, tous les jours de l’année. Il se réserve néanmoins la possibilité d’interrompre le service d’hébergement pour les durées les plus courtes possibles notamment à des fins de maintenance, d’amélioration de ses infrastructures, de défaillance de ses infrastructures ou si les Prestations et Services génèrent un trafic réputé anormal.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;et l’hébergeur ne pourront être tenus responsables en cas de dysfonctionnement du réseau Internet, des lignes téléphoniques ou du matériel informatique et de téléphonie lié notamment à l’encombrement du réseau empêchant l’accès au serveur.</p>' . "\n\n";

    // 5. Propriété intellectuelle
    $html .= '<h2 class="wp-block-heading">5. Propriété intellectuelle et contrefaçons.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;est propriétaire des droits de propriété intellectuelle et détient les droits d’usage sur tous les éléments accessibles sur le site internet, notamment les textes, images, graphismes, logos, vidéos, icônes et sons. Toute reproduction, représentation, modification, publication, adaptation de tout ou partie des éléments du site, quel que soit le moyen ou le procédé utilisé, est interdite, sauf autorisation écrite préalable de :&nbsp;' . $e_url_link . '.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Toute exploitation non autorisée du site ou de l’un quelconque des éléments qu’il contient sera considérée comme constitutive d’une contrefaçon et poursuivie conformément aux dispositions des articles L.335-2 et suivants du Code de Propriété Intellectuelle.</p>' . "\n\n";

    // 6. Limitations de responsabilité
    $html .= '<h2 class="wp-block-heading">6. Limitations de responsabilité.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;agit en tant qu’éditeur du site.&nbsp;' . $e_url_link . '&nbsp;est responsable de la qualité et de la véracité du Contenu qu’il publie.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;ne pourra être tenu responsable des dommages directs et indirects causés au matériel de l’utilisateur, lors de l’accès au site internet&nbsp;' . $e_url_link . ', et résultant soit de l’utilisation d’un matériel ne répondant pas aux spécifications indiquées au point 4, soit de l’apparition d’un bug ou d’une incompatibilité.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;ne pourra également être tenu responsable des dommages indirects (tels par exemple qu’une perte de marché ou perte d’une chance) consécutifs à l’utilisation du site&nbsp;' . $e_url_link . '. Des espaces interactifs (possibilité de poser des questions dans l’espace contact) sont à la disposition des utilisateurs.&nbsp;' . $e_url_link . '&nbsp;se réserve le droit de supprimer, sans mise en demeure préalable, tout contenu déposé dans cet espace qui contreviendrait à la législation applicable en France, en particulier aux dispositions relatives à la protection des données. Le cas échéant,&nbsp;' . $e_url_link . '&nbsp;se réserve également la possibilité de mettre en cause la responsabilité civile et/ou pénale de l’utilisateur, notamment en cas de message à caractère raciste, injurieux, diffamant, ou pornographique, quel que soit le support utilisé (texte, photographie …).</p>' . "\n\n";

    // 7. Gestion des données personnelles
    $html .= '<h2 class="wp-block-heading">7. Gestion des données personnelles.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le Client est informé des réglementations concernant la communication marketing, la loi du 21 Juin 2014 pour la confiance dans l’Economie Numérique, la Loi Informatique et Liberté du 06 Août 2004 ainsi que du Règlement Général sur la Protection des Données (RGPD : n° 2016-679).</p>' . "\n\n";

    // 7.1
    $html .= '<h3 class="wp-block-heading">7.1 Responsables de la collecte des données personnelles</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Pour les Données Personnelles collectées dans le cadre de la création du compte personnel de l’Utilisateur et de sa navigation sur le Site, le responsable du traitement des Données Personnelles est : ' . $e_prop . '.&nbsp;' . $e_url_link . '&nbsp;est représenté par ' . $e_resp . ', son représentant légal</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">En tant que responsable du traitement des données qu’il collecte,&nbsp;' . $e_url_link . '&nbsp;s’engage à respecter le cadre des dispositions légales en vigueur. Il lui appartient notamment au Client d’établir les finalités de ses traitements de données, de fournir à ses prospects et clients, à partir de la collecte de leurs consentements, une information complète sur le traitement de leurs données personnelles et de maintenir un registre des traitements conforme à la réalité. Chaque fois que&nbsp;' . $e_url_link . '&nbsp;traite des Données Personnelles,&nbsp;' . $e_url_link . '&nbsp;prend toutes les mesures raisonnables pour s’assurer de l’exactitude et de la pertinence des Données Personnelles au regard des finalités pour lesquelles&nbsp;' . $e_url_link . '&nbsp;les traite.</p>' . "\n\n";

    // 7.2
    $html .= '<h3 class="wp-block-heading">7.2 Finalité des données collectées</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;est susceptible de traiter tout ou partie des données :</p>' . "\n\n";
    $html .= '<ul class="wp-block-list">' . "\n";
    $html .= '<li>pour permettre la navigation sur le Site et la gestion et la traçabilité des prestations et services commandés par l’utilisateur : données de connexion et d’utilisation du Site, facturation, historique des commandes, etc.</li>' . "\n";
    $html .= '<li>pour prévenir et lutter contre la fraude informatique (spamming, hacking…) : matériel informatique utilisé pour la navigation, l’adresse IP, le mot de passe (hashé)</li>' . "\n";
    $html .= '<li>pour améliorer la navigation sur le Site : données de connexion et d’utilisation</li>' . "\n";
    $html .= '<li>pour mener des enquêtes de satisfaction facultatives sur ' . $e_url_link . ' : adresse email</li>' . "\n";
    $html .= '<li>pour mener des campagnes de communication (sms, mail) : numéro de téléphone, adresse email</li>' . "\n";
    $html .= '</ul>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;ne commercialise pas vos données personnelles qui sont donc uniquement utilisées par nécessité ou à des fins statistiques et d’analyses.</p>' . "\n\n";

    // 7.3
    $html .= '<h3 class="wp-block-heading">7.3 Droit d’accès, de rectification et d’opposition</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Conformément à la réglementation européenne en vigueur, les Utilisateurs de&nbsp;' . $e_url_link . '&nbsp;disposent des droits suivants :</p>' . "\n\n";
    $html .= '<ul class="wp-block-list">' . "\n";
    $html .= '<li>droit d&rsquo;accès (article 15 RGPD) et de rectification (article 16 RGPD), de mise à jour, de complétude des données des Utilisateurs droit de verrouillage ou d’effacement des données des Utilisateurs à caractère personnel (article 17 du RGPD), lorsqu’elles sont inexactes, incomplètes, équivoques, périmées, ou dont la collecte, l&rsquo;utilisation, la communication ou la conservation est interdite</li>' . "\n";
    $html .= '<li>droit de retirer à tout moment un consentement (article 13-2c RGPD)</li>' . "\n";
    $html .= '<li>droit à la limitation du traitement des données des Utilisateurs (article 18 RGPD)</li>' . "\n";
    $html .= '<li>droit d’opposition au traitement des données des Utilisateurs (article 21 RGPD)</li>' . "\n";
    $html .= '<li>droit à la portabilité des données que les Utilisateurs auront fournies, lorsque ces données font l’objet de traitements automatisés fondés sur leur consentement ou sur un contrat (article 20 RGPD)</li>' . "\n";
    $html .= '<li>droit de définir le sort des données des Utilisateurs après leur mort et de choisir à qui ' . $e_url_link . ' devra communiquer (ou non) ses données à un tiers qu’ils aura préalablement désigné</li>' . "\n";
    $html .= '</ul>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Dès que&nbsp;' . $e_url_link . '&nbsp;a connaissance du décès d’un Utilisateur et à défaut d’instructions de sa part,&nbsp;' . $e_url_link . '&nbsp;s’engage à détruire ses données, sauf si leur conservation s’avère nécessaire à des fins probatoires ou pour répondre à une obligation légale.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Si l’Utilisateur souhaite savoir comment&nbsp;' . $e_url_link . '&nbsp;utilise ses Données Personnelles, demander à les rectifier ou s’oppose à leur traitement, l’Utilisateur peut contacter&nbsp;' . $e_url_link . '&nbsp;par écrit à l’adresse suivante : ' . $e_dpo . ' – DPO, ' . $e_prop . '<br>' . $e_adresse . '.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Dans ce cas, l’Utilisateur doit indiquer les Données Personnelles qu’il souhaiterait que&nbsp;' . $e_url_link . '&nbsp;corrige, mette à jour ou supprime, en s’identifiant précisément avec une copie d’une pièce d’identité (carte d’identité ou passeport).</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Les demandes de suppression de Données Personnelles seront soumises aux obligations qui sont imposées à&nbsp;' . $e_url_link . '&nbsp;par la loi, notamment en matière de conservation ou d’archivage des documents. Enfin, les Utilisateurs de&nbsp;' . $e_url_link . '&nbsp;peuvent déposer une réclamation auprès des autorités de contrôle, et notamment de la CNIL (https://www.cnil.fr/fr/plaintes).</p>' . "\n\n";

    // Formulaire RGPD — placeholder remplacé à l'affichage par the_content
    $html .= '<!-- KDCOM_PRIVACY_FORM -->' . "\n\n";

    // 7.4
    $html .= '<h3 class="wp-block-heading">7.4 Non-communication des données personnelles</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;s’interdit de traiter, héberger ou transférer les Informations collectées sur ses Clients vers un pays situé en dehors de l’Union européenne ou reconnu comme « non adéquat » par la Commission européenne sans en informer préalablement le client. Pour autant,&nbsp;' . $e_url_link . '&nbsp;reste libre du choix de ses sous-traitants techniques et commerciaux à la condition qu’il présentent les garanties suffisantes au regard des exigences du Règlement Général sur la Protection des Données (RGPD : n° 2016-679).</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;s’engage à prendre toutes les précautions nécessaires afin de préserver la sécurité des Informations et notamment qu’elles ne soient pas communiquées à des personnes non autorisées. Cependant, si un incident impactant l’intégrité ou la confidentialité des Informations du Client est portée à la connaissance de&nbsp;' . $e_url_link . ', celle-ci devra dans les meilleurs délais informer le Client et lui communiquer les mesures de corrections prises. Par ailleurs&nbsp;' . $e_url_link . '&nbsp;ne collecte aucune « données sensibles ».</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Les Données Personnelles de l’Utilisateur peuvent être traitées par des filiales de&nbsp;' . $e_url_link . '&nbsp;et des sous-traitants (prestataires de services), exclusivement afin de réaliser les finalités de la présente politique.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Dans la limite de leurs attributions respectives et pour les finalités rappelées ci-dessus, les principales personnes susceptibles d’avoir accès aux données des Utilisateurs de&nbsp;' . $e_url_link . '&nbsp;sont principalement les agents de notre service client.</p>' . "\n\n";

    // 8. Notification d'incident
    $html .= '<h2 class="wp-block-heading">8. Notification d’incident</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Quels que soient les efforts fournis, aucune méthode de transmission sur Internet et aucune méthode de stockage électronique n&rsquo;est complètement sûre. Nous ne pouvons en conséquence pas garantir une sécurité absolue. Si nous prenions connaissance d&rsquo;une brèche de la sécurité, nous avertirions les utilisateurs concernés afin qu’ils puissent prendre les mesures appropriées. Nos procédures de notification d’incident tiennent compte de nos obligations légales, qu’elles se situent au niveau national ou européen. Nous nous engageons à informer pleinement nos clients de toutes les questions relevant de la sécurité de leur compte et à leur fournir toutes les informations nécessaires pour les aider à respecter leurs propres obligations réglementaires en matière de reporting.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Aucune information personnelle de l&rsquo;utilisateur du site&nbsp;' . $e_url_link . '&nbsp;n&rsquo;est publiée à l&rsquo;insu de l&rsquo;utilisateur, échangée, transférée, cédée ou vendue sur un support quelconque à des tiers. Seule l&rsquo;hypothèse du rachat de&nbsp;' . $e_url_link . '&nbsp;et de ses droits permettrait la transmission des dites informations à l&rsquo;éventuel acquéreur qui serait à son tour tenu de la même obligation de conservation et de modification des données vis à vis de l&rsquo;utilisateur du site&nbsp;' . $e_url_link . '.</p>' . "\n\n";

    // Sécurité
    $html .= '<h3 class="wp-block-heading">Sécurité</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Pour assurer la sécurité et la confidentialité des Données Personnelles,&nbsp;' . $e_url_link . '&nbsp;utilise des réseaux protégés par des dispositifs standards tels que pare-feu, pseudonymisation, encryption et mot de passe.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Lors du traitement des Données Personnelles,&nbsp;' . $e_url_link . '&nbsp;prend toutes les mesures raisonnables visant à les protéger contre toute perte, utilisation détournée, accès non autorisé, divulgation, altération ou destruction.</p>' . "\n\n";

    // 9. Cookies
    $html .= '<h2 class="wp-block-heading">9. Liens hypertextes « cookies » et balises (“tags”) internet</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le site&nbsp;' . $e_url_link . '&nbsp;contient un certain nombre de liens hypertextes vers d’autres sites, mis en place avec l’autorisation de&nbsp;' . $e_url_link . '. Cependant,&nbsp;' . $e_url_link . '&nbsp;n’a pas la possibilité de vérifier le contenu des sites ainsi visités, et n’assumera en conséquence aucune responsabilité de ce fait. Sauf si vous décidez de désactiver les cookies, vous acceptez que le site puisse les utiliser. Vous pouvez à tout moment désactiver ces cookies et ce gratuitement à partir des possibilités de désactivation qui vous sont offertes et rappelées ci-après, sachant que cela peut réduire ou empêcher l’accessibilité à tout ou partie des Services proposés par le site.</p>' . "\n\n";

    // 9.1
    $html .= '<h3 class="wp-block-heading">9.1. « COOKIES »</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Un « cookie » est un petit fichier d’information envoyé sur le navigateur de l’Utilisateur et enregistré au sein du terminal de l’Utilisateur (ex : ordinateur, smartphone), (ci-après « Cookies »). Ce fichier comprend des informations telles que le nom de domaine de l’Utilisateur, le fournisseur d’accès Internet de l’Utilisateur, le système d’exploitation de l’Utilisateur, ainsi que la date et l’heure d’accès. Les Cookies ne risquent en aucun cas d’endommager le terminal de l’Utilisateur.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;est susceptible de traiter les informations de l’Utilisateur concernant sa visite du Site, telles que les pages consultées, les recherches effectuées. Ces informations permettent à&nbsp;' . $e_url_link . '&nbsp;d’améliorer le contenu du Site, de la navigation de l’Utilisateur.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Les Cookies facilitant la navigation et/ou la fourniture des services proposés par le Site, l’Utilisateur peut configurer son navigateur pour qu’il lui permette de décider s’il souhaite ou non les accepter de manière à ce que des Cookies soient enregistrés dans le terminal ou, au contraire, qu’ils soient rejetés, soit systématiquement, soit selon leur émetteur. L’Utilisateur peut également configurer son logiciel de navigation de manière à ce que l’acceptation ou le refus des Cookies lui soient proposés ponctuellement, avant qu’un Cookie soit susceptible d’être enregistré dans son terminal.&nbsp;' . $e_url_link . '&nbsp;informe l’Utilisateur que, dans ce cas, il se peut que les fonctionnalités de son logiciel de navigation ne soient pas toutes disponibles.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Si l’Utilisateur refuse l’enregistrement de Cookies dans son terminal ou son navigateur, ou si l’Utilisateur supprime ceux qui y sont enregistrés, l’Utilisateur est informé que sa navigation et son expérience sur le Site peuvent être limitées. Cela pourrait également être le cas lorsque&nbsp;' . $e_url_link . '&nbsp;ou l’un de ses prestataires ne peut pas reconnaître, à des fins de compatibilité technique, le type de navigateur utilisé par le terminal, les paramètres de langue et d’affichage ou le pays depuis lequel le terminal semble connecté à Internet.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le cas échéant,&nbsp;' . $e_url_link . '&nbsp;décline toute responsabilité pour les conséquences liées au fonctionnement dégradé du Site et des services éventuellement proposés par&nbsp;' . $e_url_link . ', résultant (i) du refus de Cookies par l’Utilisateur (ii) de l’impossibilité pour&nbsp;' . $e_url_link . '&nbsp;d’enregistrer ou de consulter les Cookies nécessaires à leur fonctionnement du fait du choix de l’Utilisateur. Pour la gestion des Cookies et des choix de l’Utilisateur, la configuration de chaque navigateur est différente. Elle est décrite dans le menu d’aide du navigateur, qui permettra de savoir de quelle manière l’Utilisateur peut modifier ses souhaits en matière de Cookies.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">À tout moment, l’Utilisateur peut faire le choix d’exprimer et de modifier ses souhaits en matière de Cookies.&nbsp;' . $e_url_link . '&nbsp;pourra en outre faire appel aux services de prestataires externes pour l’aider à recueillir et traiter les informations décrites dans cette section.</p>' . "\n\n";

    // 9.2 Balises internet
    $html .= '<h3 class="wp-block-heading">9.2. BALISES (“TAGS”) INTERNET</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_url_link . '&nbsp;peut employer occasionnellement des balises Internet (également appelées « tags », ou balises d’action, GIF à un pixel, GIF transparents, GIF invisibles et GIF un à un) et les déployer par l’intermédiaire d’un partenaire spécialiste d’analyses Web susceptible de se trouver (et donc de stocker les informations correspondantes, y compris l’adresse IP de l’Utilisateur) dans un pays étranger.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Ces balises sont placées à la fois dans les publicités en ligne permettant aux internautes d’accéder au Site, et sur les différentes pages de celui-ci.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Cette technologie permet à&nbsp;' . $e_url_link . '&nbsp;d’évaluer les réponses des visiteurs face au Site et l’efficacité de ses actions (par exemple, le nombre de fois où une page est ouverte et les informations consultées), ainsi que l’utilisation de ce Site par l’Utilisateur.</p>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Le prestataire externe pourra éventuellement recueillir des informations sur les visiteurs du Site et d’autres sites Internet grâce à ces balises, constituer des rapports sur l’activité du Site à l’attention de&nbsp;' . $e_url_link . ', et fournir d’autres services relatifs à l’utilisation de celui-ci et d’Internet.</p>' . "\n\n";

    // 10. Gestion des formulaires
    $html .= '<h2 class="wp-block-heading">10. Gestion des formulaires</h2>' . "\n\n";
    $html .= '<h3 class="wp-block-heading">Quels formulaires collectent des données personnelles&nbsp;?</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">' . $e_forms . '</p>' . "\n\n";
    $html .= '<h3 class="wp-block-heading">Quelles données personnelles collectons-nous et pourquoi&nbsp;?</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Lorsque les visiteurs ou les utilisateurs soumettent un formulaire, nous capturons leur <strong>adresse IP</strong> pour la protection anti-spam. Nous capturons également leur <strong>adresse e-mail</strong> et pouvons capturer d’autres données personnelles incluses dans les champs du formulaire.</p>' . "\n\n";
    $html .= '<h3 class="wp-block-heading">Combien de temps nous conservons vos données</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Lorsque les visiteurs ou les utilisateurs soumettent un formulaire, nous conservons les données pendant ' . $e_duree . '.</p>' . "\n\n";
    $html .= '<h3 class="wp-block-heading">Où nous envoyons vos données</h3>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Toutes les données collectées peuvent être affichées publiquement et nous les envoyons à nos employés ou sous-traitants pour qu’ils effectuent les actions nécessaires en fonction de la soumission du formulaire.</p>' . "\n\n";

    // Tierces parties (généré depuis Tarteaucitron)
    $html .= $third_party_html . "\n";

    // 11. Droit applicable
    $html .= '<h2 class="wp-block-heading">11. Droit applicable et attribution de juridiction.</h2>' . "\n\n";
    $html .= '<p class="wp-block-paragraph">Tout litige en relation avec l’utilisation du site&nbsp;' . $e_url_link . '&nbsp;est soumis au droit français. En dehors des cas où la loi ne le permet pas, il est fait attribution exclusive de juridiction aux tribunaux compétents de ' . $e_ville . '</p>' . "\n";

    // --- Récupération ou création de la page de confidentialité WP ---
    $page_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );

    if ( ! $page_id || ! get_post( $page_id ) ) {
        // Créer la page si elle n'existe pas
        $page_id = wp_insert_post( array(
            'post_title'   => 'Politique de confidentialité',
            'post_name'    => 'politique-de-confidentialite',
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_parent'  => 0,
        ) );

        if ( is_wp_error( $page_id ) ) {
            return array(
                'success' => false,
                'message' => 'Erreur lors de la création de la page : ' . $page_id->get_error_message(),
                'page_id' => 0,
            );
        }

        update_option( 'wp_page_for_privacy_policy', $page_id );
    }

    // --- Mise à jour du contenu de la page ---
    $result = wp_update_post( array(
        'ID'           => $page_id,
        'post_content' => wp_kses_post( $html ),
    ), true );

    if ( is_wp_error( $result ) ) {
        return array(
            'success' => false,
            'message' => 'Erreur lors de la mise à jour de la page : ' . $result->get_error_message(),
            'page_id' => $page_id,
        );
    }

    return array(
        'success' => true,
        'message' => 'La page « Politique de confidentialité » a été générée avec succès (ID : ' . $page_id . ').',
        'page_id' => $page_id,
    );
}
