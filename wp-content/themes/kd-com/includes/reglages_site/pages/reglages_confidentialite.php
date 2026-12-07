<?php
/**
 * Sous-page d'administration : Politique de confidentialité
 *
 * Permet de saisir les informations légales du client et de générer
 * automatiquement la page de politique de confidentialité WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Affiche la page d'administration de la politique de confidentialité.
 */
function afficher_reglages_confidentialite() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // Traitement du formulaire de génération
    if ( isset( $_POST['kdcom_generate_privacy'] ) && isset( $_POST['kdcom_privacy_nonce'] ) ) {
        if ( wp_verify_nonce( $_POST['kdcom_privacy_nonce'], 'kdcom_generate_privacy_action' ) ) {
            $result = kdcom_generate_privacy_page();
            if ( $result['success'] ) {
                $page_url = get_permalink( $result['page_id'] );
                echo '<div class="notice notice-success"><p>✅ ' . esc_html( $result['message'] ) . ' <a href="' . esc_url( $page_url ) . '" target="_blank">Voir la page</a></p></div>';
            } else {
                echo '<div class="notice notice-error"><p>❌ ' . esc_html( $result['message'] ) . '</p></div>';
            }
        } else {
            echo '<div class="notice notice-error"><p>❌ Nonce invalide.</p></div>';
        }
    }

    // Récupérer les services Tarteaucitron actifs pour affichage
    $active_services = kdcom_get_active_legal_services();
    ?>
    <div class="wrap">
        <h1>📜 Politique de confidentialité</h1>
        <p class="description">Saisissez les informations légales du client ci-dessous. Elles seront utilisées pour générer automatiquement la page de politique de confidentialité WordPress.</p>

        <div class="notice notice-warning" style="margin: 20px 0;">
            <p><strong>⚠️ Attention :</strong> le bouton « Générer » remplacera le contenu de la page de confidentialité WordPress (<code>wp_page_for_privacy_policy</code>) par le texte généré automatiquement.</p>
        </div>

        <form method="post" action="options.php">
            <?php
            settings_fields( 'reglages_site_confidentialite_group' );
            do_settings_sections( 'reglages-site-confidentialite' );
            submit_button( '💾 Enregistrer les informations' );
            ?>
        </form>

        <hr style="margin: 30px 0;">

        <h2>🔄 Générer la page de confidentialité</h2>
        <p>Cette action génère le contenu HTML complet (mentions légales + politique RGPD + services tiers détectés) et l'enregistre dans la page de confidentialité WordPress.</p>

        <?php if ( ! empty( $active_services ) ) : ?>
            <h3>🔌 Services tiers détectés (depuis Tarteaucitron)</h3>
            <ul style="list-style: disc; margin-left: 20px;">
                <?php foreach ( $active_services as $service ) : ?>
                    <li>
                        <strong><?php echo esc_html( $service['name'] ); ?></strong>
                        <?php if ( ! empty( $service['privacy_url'] ) ) : ?>
                            — <a href="<?php echo esc_url( $service['privacy_url'] ); ?>" target="_blank"><?php echo esc_html( $service['privacy_url'] ); ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else : ?>
            <p><em>Aucun service tiers actif dans Tarteaucitron. <a href="<?php echo esc_url( admin_url( 'admin.php?page=reglages_tarteaucitron' ) ); ?>">Configurer Tarteaucitron</a></em></p>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field( 'kdcom_generate_privacy_action', 'kdcom_privacy_nonce' ); ?>
            <p class="submit">
                <button type="submit" name="kdcom_generate_privacy" value="1" class="button button-primary button-large">
                    ⚡ Générer / Mettre à jour la politique de confidentialité
                </button>
            </p>
        </form>
    </div>
    <?php
}

/**
 * Enregistrement des champs de réglages.
 */
add_action( 'admin_init', function() {
    $group = 'reglages_site_confidentialite_group';
    $page  = 'reglages-site-confidentialite';

    // Section : Identité du site
    add_settings_section( 'section_identite', '🏢 Identité du site', null, $page );

    register_setting( $group, 'legal_nom_site', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => get_bloginfo( 'name' ),
    ] );
    add_settings_field( 'legal_nom_site', 'Nom du site', function() {
        echo '<input type="text" name="legal_nom_site" value="' . esc_attr( get_option( 'legal_nom_site', get_bloginfo( 'name' ) ) ) . '" class="regular-text">';
    }, $page, 'section_identite' );

    register_setting( $group, 'legal_url_site', [
        'type'              => 'string',
        'sanitize_callback' => 'esc_url_raw',
        'default'           => home_url( '/' ),
    ] );
    add_settings_field( 'legal_url_site', 'URL du site', function() {
        echo '<input type="url" name="legal_url_site" value="' . esc_attr( get_option( 'legal_url_site', home_url( '/' ) ) ) . '" class="regular-text" placeholder="https://www.exemple.com/">';
    }, $page, 'section_identite' );

    // Section : Responsable légal
    add_settings_section( 'section_legal', '⚖️ Responsable légal', null, $page );

    register_setting( $group, 'legal_proprietaire', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    add_settings_field( 'legal_proprietaire', 'Propriétaire (nom / société)', function() {
        echo '<input type="text" name="legal_proprietaire" value="' . esc_attr( get_option( 'legal_proprietaire', '' ) ) . '" class="regular-text" placeholder="Ex : Taillandier Dominique ou SARL Exemple">';
    }, $page, 'section_legal' );

    register_setting( $group, 'legal_adresse', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_textarea_field',
    ] );
    add_settings_field( 'legal_adresse', 'Adresse postale', function() {
        echo '<textarea name="legal_adresse" rows="3" class="large-text" placeholder="21 rue Guy Moquet&#10;53000 Laval">' . esc_textarea( get_option( 'legal_adresse', '' ) ) . '</textarea>';
    }, $page, 'section_legal' );

    register_setting( $group, 'legal_responsable_publication', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    add_settings_field( 'legal_responsable_publication', 'Responsable de publication', function() {
        echo '<input type="text" name="legal_responsable_publication" value="' . esc_attr( get_option( 'legal_responsable_publication', '' ) ) . '" class="regular-text" placeholder="Nom du responsable de publication">';
    }, $page, 'section_legal' );

    register_setting( $group, 'legal_email', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_email',
    ] );
    add_settings_field( 'legal_email', 'Email de contact', function() {
        echo '<input type="email" name="legal_email" value="' . esc_attr( get_option( 'legal_email', get_option( 'admin_email', '' ) ) ) . '" class="regular-text">';
    }, $page, 'section_legal' );

    register_setting( $group, 'legal_dpo', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    add_settings_field( 'legal_dpo', 'Délégué à la protection des données (DPO)', function() {
        echo '<input type="text" name="legal_dpo" value="' . esc_attr( get_option( 'legal_dpo', '' ) ) . '" class="regular-text" placeholder="Nom du DPO">';
        echo '<p class="description">Laissez vide si le responsable de publication fait aussi office de DPO.</p>';
    }, $page, 'section_legal' );

    // Section : Intervenants techniques
    add_settings_section( 'section_tech', '🔧 Intervenants techniques', null, $page );

    register_setting( $group, 'legal_webmaster', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    add_settings_field( 'legal_webmaster', 'Webmaster', function() {
        echo '<input type="text" name="legal_webmaster" value="' . esc_attr( get_option( 'legal_webmaster', '' ) ) . '" class="regular-text" placeholder="Ex : KD-COM // Kevin Deffay — contact@kd-com.fr">';
    }, $page, 'section_tech' );

    register_setting( $group, 'legal_hebergeur', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    add_settings_field( 'legal_hebergeur', 'Hébergeur', function() {
        echo '<input type="text" name="legal_hebergeur" value="' . esc_attr( get_option( 'legal_hebergeur', '' ) ) . '" class="regular-text" placeholder="Ex : ovh — 2 rue Kellermann 59100 Roubaix">';
    }, $page, 'section_tech' );

    // Section : Données personnelles
    add_settings_section( 'section_data', '🔒 Données personnelles', null, $page );

    register_setting( $group, 'legal_ville_tribunal', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
    ] );
    add_settings_field( 'legal_ville_tribunal', 'Ville du tribunal compétent', function() {
        echo '<input type="text" name="legal_ville_tribunal" value="' . esc_attr( get_option( 'legal_ville_tribunal', '' ) ) . '" class="regular-text" placeholder="Ex : Laval">';
    }, $page, 'section_data' );

    register_setting( $group, 'legal_formulaires', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_textarea_field',
    ] );
    add_settings_field( 'legal_formulaires', 'Formulaires collectant des données', function() {
        echo '<textarea name="legal_formulaires" rows="2" class="large-text" placeholder="Ex : Les formulaires de contact et de commande.">' . esc_textarea( get_option( 'legal_formulaires', 'Les formulaires de contact.' ) ) . '</textarea>';
    }, $page, 'section_data' );

    register_setting( $group, 'legal_duree_conservation', [
        'type'              => 'string',
        'sanitize_callback' => 'sanitize_text_field',
        'default'           => '30 jours',
    ] );
    add_settings_field( 'legal_duree_conservation', 'Durée de conservation des données', function() {
        echo '<input type="text" name="legal_duree_conservation" value="' . esc_attr( get_option( 'legal_duree_conservation', '30 jours' ) ) . '" class="regular-text" placeholder="Ex : 30 jours">';
    }, $page, 'section_data' );
} );
