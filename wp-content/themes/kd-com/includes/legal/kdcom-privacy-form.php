<?php
/**
 * Formulaire RGPD — Demande d'export / suppression de données personnelles.
 *
 * Le formulaire est injecté via le filtre the_content (placeholder HTML),
 * le JS est dans un fichier externe enqueued uniquement sur la page de confidentialité.
 * 14 couches de sécurité côté serveur (voir kdcom_privacy_handle_request).
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Domaines email jetables à bloquer.
 */
function kdcom_privacy_disposable_domains() {
    return array(
        'mailinator.com', 'tempmail.com', '10minutemail.com', 'guerrillamail.com',
        'yopmail.com', 'throwawaymail.com', 'temp-mail.org', 'fakeinbox.com',
        'sharklasers.com', 'getairmail.com', 'mailnesia.com', 'trashmail.com',
        'dispostable.com', 'mintemail.com', 'spamgourmet.com',
    );
}

/**
 * Handler AJAX sécurisé — crée une demande RGPD native WordPress.
 */
function kdcom_privacy_handle_request() {
    // 1. Nonce
    if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'kdcom_privacy_ajax' ) ) {
        wp_send_json_error( array( 'message' => 'Session expiree, veuillez recharger la page.' ), 403 );
    }

    // 2. Referer meme domaine
    $referer   = wp_get_referer();
    $home_host = wp_parse_url( home_url(), PHP_URL_HOST );
    $ref_host  = $referer ? wp_parse_url( $referer, PHP_URL_HOST ) : '';
    if ( ! $ref_host || strtolower( $ref_host ) !== strtolower( $home_host ) ) {
        error_log( '[KD-COM Privacy] Referer externe bloque : ' . sanitize_text_field( $referer ?: 'aucun' ) );
        wp_send_json_error( array( 'message' => 'Requete non autorisee.' ), 403 );
    }

    // 3. Honeypot
    if ( ! empty( $_POST['kdcom_website'] ) ) {
        error_log( '[KD-COM Privacy] Honeypot — IP : ' . sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '?' ) );
        wp_send_json_success( array( 'message' => 'Si cette adresse est enregistree, un email de confirmation vous a ete envoye.' ) );
    }

    // 4. Timestamp anti-bot (min 3s)
    $ts = isset( $_POST['kdcom_ts'] ) ? absint( $_POST['kdcom_ts'] ) : 0;
    if ( $ts === 0 || ( time() - $ts ) < 3 ) {
        error_log( '[KD-COM Privacy] Soumission trop rapide — IP : ' . sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '?' ) );
        wp_send_json_success( array( 'message' => 'Si cette adresse est enregistree, un email de confirmation vous a ete envoye.' ) );
    }

    // 5. Rate limit IP (max 3/h)
    $ip       = sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' );
    $ip_key   = 'kdcom_prq_ip_' . md5( $ip );
    $ip_count = (int) get_transient( $ip_key );
    if ( $ip_count >= 3 ) {
        error_log( '[KD-COM Privacy] Rate limit IP depasse — ' . $ip );
        wp_send_json_error( array( 'message' => 'Trop de demandes. Reessayez plus tard.' ), 429 );
    }
    set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS );

    // 6. Sanitization
    $email   = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
    $action  = isset( $_POST['action_type'] ) ? sanitize_text_field( $_POST['action_type'] ) : '';
    $consent = isset( $_POST['consent'] );

    // 7. Validation email
    if ( empty( $email ) || ! is_email( $email ) ) {
        wp_send_json_error( array( 'message' => 'Adresse email invalide.' ), 400 );
    }
    $domain = strtolower( substr( strrchr( $email, '@' ), 1 ) );
    if ( in_array( $domain, kdcom_privacy_disposable_domains(), true ) ) {
        error_log( '[KD-COM Privacy] Email jetable bloque : ' . $email );
        wp_send_json_error( array( 'message' => 'Les adresses jetables ne sont pas acceptees.' ), 400 );
    }

    // 8. Liste blanche action
    if ( ! in_array( $action, array( 'export_personal_data', 'remove_personal_data' ), true ) ) {
        wp_send_json_error( array( 'message' => 'Type de demande invalide.' ), 400 );
    }

    // 9. Consentement
    if ( ! $consent ) {
        wp_send_json_error( array( 'message' => 'Vous devez certifier etre le titulaire de cette adresse.' ), 400 );
    }

    // 10. Taille max
    if ( strlen( $email ) > 254 ) {
        wp_send_json_error( array( 'message' => 'Adresse trop longue.' ), 400 );
    }

    // 11. Rate limit email (max 2/24h)
    $mail_key   = 'kdcom_prq_mail_' . md5( strtolower( $email ) );
    $mail_count = (int) get_transient( $mail_key );
    if ( $mail_count >= 2 ) {
        error_log( '[KD-COM Privacy] Rate limit email depasse — ' . $email );
        wp_send_json_error( array( 'message' => 'Trop de demandes pour cette adresse. Reessayez demain.' ), 429 );
    }
    set_transient( $mail_key, $mail_count + 1, DAY_IN_SECONDS );

    // 12. Creation demande WP native
    $request_id = wp_create_user_request( $email, $action );
    if ( is_wp_error( $request_id ) ) {
        error_log( '[KD-COM Privacy] Erreur creation : ' . $request_id->get_error_message() );
        wp_send_json_error( array( 'message' => 'Une erreur est survenue.' ), 500 );
    }

    // 13. Email de confirmation
    wp_send_user_request( $request_id );

    // 14. Reponse generique anti-enumeration
    wp_send_json_success( array(
        'message' => 'Si cette adresse est enregistree chez nous, un email de confirmation vient de vous etre envoye. Veuillez cliquer sur le lien qu\'il contient pour valider votre demande.',
    ) );
}
add_action( 'wp_ajax_kdcom_privacy_request', 'kdcom_privacy_handle_request' );
add_action( 'wp_ajax_nopriv_kdcom_privacy_request', 'kdcom_privacy_handle_request' );

/**
 * HTML simple du formulaire (sans icons, sans script inline).
 */
function kdcom_privacy_form_html() {
    $nonce = wp_create_nonce( 'kdcom_privacy_ajax' );
    $ts    = time();

    ob_start();
    ?>
    <div id="kdcom-privacy-form-wrapper" class="forminator-wrapper">
        <h4>Exercer mes droits (RGPD)</h4>
        <p>Conformement au RGPD, vous pouvez demander l'export ou la suppression de vos donnees personnelles. Un email de confirmation vous sera envoye pour valider votre demande.</p>

        <form id="kdcom-privacy-form" class="forminator-form">
            <input type="hidden" name="action" value="kdcom_privacy_request">
            <input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">
            <input type="hidden" name="kdcom_ts" value="<?php echo esc_attr( $ts ); ?>">

            <!-- Honeypot -->
            <p style="display:none;">
                <label>Ne pas remplir ce champ
                    <input type="text" name="kdcom_website" tabindex="-1" autocomplete="off">
                </label>
            </p>

            <p class="forminator-field">
                <label for="kdcom-email">Votre adresse email :</label><br>
                <input type="email" id="kdcom-email" name="email" required maxlength="254" autocomplete="email">
            </p>

            <fieldset class="forminator-field">
                <legend>Type de demande :</legend>
                <label>
                    <input type="radio" name="action_type" value="export_personal_data" checked>
                    Exporter mes donnees personnelles (droit d'acces — art. 15 RGPD)
                </label><br>
                <label>
                    <input type="radio" name="action_type" value="remove_personal_data">
                    Supprimer mes donnees personnelles (droit a l'effacement — art. 17 RGPD)
                </label>
            </fieldset>

            <p class="forminator-field">
                <label>
                    <input type="checkbox" name="consent" required>
                    Je certifie etre le titulaire de l'adresse email saisie et je demande le traitement de ma requete conformement a la politique de confidentialite du site.
                </label>
            </p>

            <p>
                <button type="submit" id="kdcom-privacy-submit" class="forminator-button">Envoyer ma demande</button>
            </p>

            <div id="kdcom-privacy-message" style="display:none;"></div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Remplace le placeholder dans le contenu de la page de confidentialité
 * par le formulaire HTML.
 */
function kdcom_privacy_inject_form( $content ) {
    if ( ! is_singular( 'page' ) ) {
        return $content;
    }
    $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
    if ( ! $privacy_page_id || get_the_ID() !== $privacy_page_id ) {
        return $content;
    }
    if ( strpos( $content, '<!-- KDCOM_PRIVACY_FORM -->' ) !== false ) {
        $content = str_replace( '<!-- KDCOM_PRIVACY_FORM -->', kdcom_privacy_form_html(), $content );
    }
    return $content;
}
add_filter( 'the_content', 'kdcom_privacy_inject_form', 20 );

/**
 * Charge le JS externe uniquement sur la page de confidentialité.
 */
function kdcom_privacy_enqueue_script() {
    $privacy_page_id = (int) get_option( 'wp_page_for_privacy_policy', 0 );
    if ( ! is_singular( 'page' ) || ! $privacy_page_id || get_the_ID() !== $privacy_page_id ) {
        return;
    }
    wp_enqueue_script(
        'kdcom-privacy-form',
        get_stylesheet_directory_uri() . '/js/kdcom-privacy-form.js',
        array(),
        '1.0.0',
        true
    );
    wp_localize_script( 'kdcom-privacy-form', 'kdcomPrivacyForm', array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
    ) );
}
add_action( 'wp_enqueue_scripts', 'kdcom_privacy_enqueue_script' );
