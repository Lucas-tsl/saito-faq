<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// -------------------- Articles / pages --------------------
// Les produits n'utilisent pas ce metabox générique : voir
// includes/saito-panel.php, qui les intègre plutôt dans le panneau "Navi"
// autonome (metabox à part, hors "Données produit" WooCommerce) — espace
// partagé pensé pour accueillir d'autres fonctionnalités de la famille
// Navi à l'avenir (ex. Stories, du plugin compagnon Saito Navi), sous
// forme d'onglets internes plutôt que chacune sa propre entrée plate dans
// "Données produit".

add_action( 'add_meta_boxes', 'saito_faq_register_meta_box' );
function saito_faq_register_meta_box() {
    foreach ( saito_faq_post_types() as $post_type ) {
        if ( 'product' === $post_type ) {
            continue;
        }
        add_meta_box( 'saito_faq_box', __( 'FAQ (Saito)', 'saito-faq' ), 'saito_faq_render_meta_box', $post_type, 'normal', 'default' );
    }
}

function saito_faq_render_meta_box( $post ) {
    wp_nonce_field( 'saito_faq_save_' . $post->ID, 'saito_faq_nonce' );
    saito_faq_render_editor_ui( saito_faq_get_for_post( $post->ID ), 'saito_faq_post', 'post', $post->ID );
}

add_action( 'save_post', 'saito_faq_save_post_meta' );
function saito_faq_save_post_meta( $post_id ) {
    if ( ! in_array( get_post_type( $post_id ), saito_faq_post_types(), true ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- le nonce est vérifié juste en dessous.
    if ( ! isset( $_POST['saito_faq_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['saito_faq_nonce'] ) ), 'saito_faq_save_' . $post_id ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $questions = isset( $_POST['saito_faq_post_question'] ) ? (array) wp_unslash( $_POST['saito_faq_post_question'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitisé dans saito_faq_sanitize_items().
    $answers   = isset( $_POST['saito_faq_post_answer'] ) ? (array) wp_unslash( $_POST['saito_faq_post_answer'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitisé dans saito_faq_sanitize_items().
    $groups    = isset( $_POST['saito_faq_post_group'] ) ? (array) wp_unslash( $_POST['saito_faq_post_group'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitisé dans saito_faq_sanitize_items().

    saito_faq_save_for_post( $post_id, saito_faq_sanitize_items( $questions, $answers, $groups ) );
}

// -------------------- Catégories (et autres taxonomies couvertes) --------------------

add_action( 'init', 'saito_faq_register_term_hooks' );
function saito_faq_register_term_hooks() {
    foreach ( saito_faq_taxonomies() as $taxonomy ) {
        add_action( "{$taxonomy}_edit_form_fields", 'saito_faq_render_term_field' );
        add_action( "edited_{$taxonomy}", 'saito_faq_save_term_meta' );
        add_action( "create_{$taxonomy}", 'saito_faq_save_term_meta' );
    }
}

function saito_faq_render_term_field( $term ) {
    // Un écran d'édition de terme n'a pas de add_meta_box() (contrairement
    // aux fiches produit, voir saito_panel_render(), saito-panel.php) : ce
    // <div class="saito-panel-box"> reproduit juste l'habillage visuel d'un
    // postbox natif WordPress (bordure + bandeau de titre "Navi"), pour que
    // les deux écrans présentent la FAQ dans une "boîte" au même style.
    ?>
    <tr class="form-field">
        <th scope="row"><label><?php esc_html_e( 'FAQ (Saito)', 'saito-faq' ); ?></label></th>
        <td>
            <div class="saito-panel-box">
                <div class="saito-panel-box-header">
                    <h3><?php esc_html_e( 'Navi', 'saito-faq' ); ?></h3>
                </div>
                <div class="saito-panel-box-body">
                    <?php
                    wp_nonce_field( 'saito_faq_save_term_' . $term->term_id, 'saito_faq_term_nonce' );
                    saito_faq_render_editor_ui( saito_faq_get_for_term( $term->term_id ), 'saito_faq_term', 'term', $term->term_id );
                    ?>
                    <p class="description"><?php esc_html_e( 'Displayed automatically at the top of this category\'s page on the site.', 'saito-faq' ); ?></p>
                </div>
            </div>
        </td>
    </tr>
    <?php
}

function saito_faq_save_term_meta( $term_id ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- le nonce est vérifié juste en dessous.
    if ( ! isset( $_POST['saito_faq_term_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['saito_faq_term_nonce'] ) ), 'saito_faq_save_term_' . $term_id ) ) {
        return;
    }
    if ( ! current_user_can( 'manage_categories' ) ) {
        return;
    }

    $questions = isset( $_POST['saito_faq_term_question'] ) ? (array) wp_unslash( $_POST['saito_faq_term_question'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitisé dans saito_faq_sanitize_items().
    $answers   = isset( $_POST['saito_faq_term_answer'] ) ? (array) wp_unslash( $_POST['saito_faq_term_answer'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitisé dans saito_faq_sanitize_items().
    $groups    = isset( $_POST['saito_faq_term_group'] ) ? (array) wp_unslash( $_POST['saito_faq_term_group'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitisé dans saito_faq_sanitize_items().

    saito_faq_save_for_term( $term_id, saito_faq_sanitize_items( $questions, $answers, $groups ) );
}

// -------------------- UI partagée (article/page/produit ET catégorie) --------------------
// Un seul balisage pour les deux contextes (data-prefix distingue les noms
// de champs à la soumission) : évite de dupliquer le HTML des rangées et le
// JS d'ajout/suppression entre le metabox post et le formulaire de terme.

function saito_faq_render_editor_ui( array $items, $field_prefix, $source_type = '', $source_id = 0 ) {
    $known_themes = saito_faq_get_known_themes();
    ?>
    <div class="saito-faq-editor" data-prefix="<?php echo esc_attr( $field_prefix ); ?>" data-empty-label="<?php esc_attr_e( 'No questions yet.', 'saito-faq' ); ?>" data-next-number="<?php echo (int) ( count( $items ) + 1 ); ?>">
        <?php if ( $known_themes ) : ?>
            <datalist id="saito-faq-themes-datalist">
                <?php foreach ( $known_themes as $theme ) : ?>
                    <option value="<?php echo esc_attr( $theme ); ?>"></option>
                <?php endforeach; ?>
            </datalist>
        <?php endif; ?>

        <div class="saito-faq-rows">
            <?php if ( empty( $items ) ) : ?>
                <p class="saito-faq-empty"><?php esc_html_e( 'No questions yet.', 'saito-faq' ); ?></p>
            <?php endif; ?>
            <?php foreach ( $items as $index => $item ) : ?>
                <?php saito_faq_render_row_markup( $field_prefix, $index + 1, $item['question'], $item['answer'], isset( $item['group'] ) ? $item['group'] : '', 0 === $index ); ?>
            <?php endforeach; ?>
        </div>
        <p><button type="button" class="button saito-faq-add-row">+ <?php esc_html_e( 'Add a question', 'saito-faq' ); ?></button></p>
        <?php
        // Zone d'annonce dédiée (WCAG 4.1.3, statut) plutôt qu'un aria-live
        // posé directement sur .saito-faq-rows : sur cette dernière, un
        // lecteur d'écran annoncerait tout le contenu de chaque nouvelle
        // ligne (libellés, éditeur TinyMCE...) à chaque ajout, bien trop
        // verbeux — voir "Question ajoutée"/"Question supprimée" dans
        // assets/js/saito-faq-admin.js. .screen-reader-text : classe
        // utilitaire fournie par WordPress lui-même en admin, pas besoin de
        // la redéfinir.
        ?>
        <div class="saito-faq-status screen-reader-text" aria-live="polite" aria-atomic="true"></div>
        <?php saito_faq_render_import_export_ui(); ?>
        <?php if ( $source_id ) : ?>
            <?php saito_faq_render_duplicate_ui( $source_type, $source_id ); ?>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Import/export JSON — opère sur le formulaire actuellement affiché (y
 * compris les modifications pas encore enregistrées), entièrement côté
 * client (voir assets/js/saito-faq-admin.js) : aucun aller-retour serveur,
 * contrairement à "Dupliquer vers…" qui copie un jeu déjà en base. Utile
 * pour migrer depuis un autre plugin FAQ ou sauvegarder/réutiliser un jeu
 * de questions en dehors de WordPress.
 */
function saito_faq_render_import_export_ui() {
    $file_id     = wp_unique_id( 'saito_faq_import_file_' );
    $textarea_id = wp_unique_id( 'saito_faq_import_' );
    ?>
    <div class="saito-faq-import-export">
        <h4><?php esc_html_e( 'Import / Export (JSON)', 'saito-faq' ); ?></h4>
        <p class="description"><?php esc_html_e( 'Export saves the questions as displayed here, including unsaved ones. Import replaces all the questions in the form with the contents of a .json file (in the format generated by Export), chosen below or pasted directly.', 'saito-faq' ); ?></p>
        <p><button type="button" class="button saito-faq-export-btn"><?php esc_html_e( 'Export as JSON', 'saito-faq' ); ?></button></p>
        <p class="saito-faq-field">
            <label for="<?php echo esc_attr( $file_id ); ?>"><?php esc_html_e( 'Choose a .json file', 'saito-faq' ); ?></label>
            <input type="file" class="saito-faq-import-file" id="<?php echo esc_attr( $file_id ); ?>" accept="application/json,.json" />
        </p>
        <p class="saito-faq-field">
            <label class="screen-reader-text" for="<?php echo esc_attr( $textarea_id ); ?>"><?php esc_html_e( 'JSON to import', 'saito-faq' ); ?></label>
            <textarea class="widefat saito-faq-import-textarea" id="<?php echo esc_attr( $textarea_id ); ?>" rows="4" placeholder="[{&quot;question&quot;:&quot;…&quot;,&quot;answer&quot;:&quot;…&quot;,&quot;group&quot;:&quot;…&quot;}]"></textarea>
            <p class="description"><?php esc_html_e( 'Filled in automatically if you choose a file above, or paste the JSON here directly.', 'saito-faq' ); ?></p>
        </p>
        <p><button type="button" class="button saito-faq-import-btn"><?php esc_html_e( 'Import', 'saito-faq' ); ?></button></p>
        <p class="saito-faq-import-status" role="status"></p>
    </div>
    <?php
}

/**
 * "Dupliquer vers…" : copie le jeu de FAQ ENREGISTRÉ (pas le formulaire en
 * cours d'édition, pour éviter de devoir synchroniser le contenu TinyMCE
 * pas encore soumis) d'une entité vers une autre — utile pour des produits
 * très proches (variantes) qui partagent les mêmes questions. Traité en
 * AJAX (saito_faq_ajax_duplicate()) plutôt qu'à la sauvegarde du formulaire :
 * la cible n'a aucun rapport avec l'entité en cours d'édition.
 */
function saito_faq_render_duplicate_ui( $source_type, $source_id ) {
    $targets = saito_faq_get_duplicate_targets( $source_type, $source_id );
    if ( empty( $targets ) ) {
        return;
    }
    $search_id = wp_unique_id( 'saito_faq_duplicate_search_' );
    ?>
    <div class="saito-faq-duplicate">
        <h4><?php esc_html_e( 'Duplicate this FAQ to…', 'saito-faq' ); ?></h4>
        <p class="description"><?php esc_html_e( 'Select one or more destinations: their existing FAQs will be replaced with the ones currently saved here. Remember to save your changes before duplicating.', 'saito-faq' ); ?></p>
        <?php if ( count( $targets ) > 5 ) : ?>
            <p class="saito-faq-field">
                <label for="<?php echo esc_attr( $search_id ); ?>"><?php esc_html_e( 'Search for a destination', 'saito-faq' ); ?></label>
                <input type="search" class="widefat saito-faq-duplicate-search" id="<?php echo esc_attr( $search_id ); ?>" placeholder="<?php esc_attr_e( 'Filter by name…', 'saito-faq' ); ?>" />
            </p>
        <?php endif; ?>
        <fieldset class="saito-faq-duplicate-targets">
            <legend class="screen-reader-text"><?php esc_html_e( 'Destinations', 'saito-faq' ); ?></legend>
            <?php foreach ( $targets as $target ) : ?>
                <label class="saito-faq-duplicate-target-option">
                    <input type="checkbox" value="<?php echo esc_attr( $target['value'] ); ?>" />
                    <?php echo esc_html( $target['label'] ); ?>
                </label>
            <?php endforeach; ?>
            <p class="saito-faq-duplicate-no-results" hidden><?php esc_html_e( 'No destination matches the search.', 'saito-faq' ); ?></p>
        </fieldset>
        <p>
            <button type="button" class="button saito-faq-duplicate-btn" data-source="<?php echo esc_attr( saito_faq_entity_key( $source_type, $source_id ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'saito_faq_duplicate' ) ); ?>"><?php esc_html_e( 'Duplicate to selection', 'saito-faq' ); ?></button>
        </p>
        <p class="saito-faq-duplicate-status" role="status"></p>
    </div>
    <?php
}

add_action( 'wp_ajax_saito_faq_duplicate', 'saito_faq_ajax_duplicate' );
function saito_faq_ajax_duplicate() {
    check_ajax_referer( 'saito_faq_duplicate', 'nonce' );

    $source  = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
    $targets = isset( $_POST['targets'] ) ? (array) wp_unslash( $_POST['targets'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- chaque entrée passée à saito_faq_parse_entity_key(), qui ne renvoie qu'un type ('post'|'term') et un id entiers validés par expression régulière.

    list( $source_type, $source_id ) = saito_faq_parse_entity_key( $source );

    if ( ! $source_type || ! saito_faq_current_user_can_edit_entity( $source_type, $source_id ) ) {
        wp_send_json_error( array( 'message' => __( 'Invalid source or insufficient permissions.', 'saito-faq' ) ) );
    }

    if ( empty( $targets ) ) {
        wp_send_json_error( array( 'message' => __( 'Choose at least one destination.', 'saito-faq' ) ) );
    }

    $items = ( 'post' === $source_type ) ? saito_faq_get_for_post( $source_id ) : saito_faq_get_for_term( $source_id );

    $done    = 0;
    $skipped = 0;
    foreach ( $targets as $target ) {
        list( $target_type, $target_id ) = saito_faq_parse_entity_key( sanitize_text_field( $target ) );
        if ( ! $target_type || ! saito_faq_current_user_can_edit_entity( $target_type, $target_id ) ) {
            $skipped++;
            continue;
        }
        if ( 'post' === $target_type ) {
            saito_faq_save_for_post( $target_id, $items );
        } else {
            saito_faq_save_for_term( $target_id, $items );
        }
        $done++;
    }

    if ( 0 === $done ) {
        wp_send_json_error( array( 'message' => __( 'No valid destination (insufficient permissions?).', 'saito-faq' ) ) );
    }

    /* translators: 1: nombre de destinations mises à jour, 2: nombre de questions dupliquées sur chacune. */
    $message_template = _n( 'Duplicated to %1$d destination (%2$d question).', 'Duplicated to %1$d destinations (%2$d questions).', $done, 'saito-faq' );
    $message           = sprintf( $message_template, $done, count( $items ) );
    if ( $skipped > 0 ) {
        /* translators: %d: nombre de destinations ignorées faute de droits suffisants. */
        $message .= ' ' . sprintf( _n( '%d destination skipped (insufficient permissions).', '%d destinations skipped (insufficient permissions).', $skipped, 'saito-faq' ), $skipped );
    }

    wp_send_json_success( array( 'message' => $message ) );
}

/**
 * Réglages de l'éditeur visuel de la réponse — utilisés à la fois ici (rendu
 * PHP des lignes déjà enregistrées, via wp_editor()) et en JS pour les
 * lignes ajoutées dynamiquement (wp.editor.initialize(), voir
 * saito_faq_enqueue_admin_assets() plus bas et assets/js/saito-faq-admin.js) :
 * les deux DOIVENT rester synchronisés pour un rendu cohérent qu'une ligne
 * vienne du serveur ou du clic sur "Ajouter une question". Barre d'outils
 * volontairement réduite (gras/italique/listes/lien) : une réponse de FAQ
 * n'a pas besoin de la mise en forme complète d'un article.
 */
function saito_faq_editor_tinymce_settings() {
    return array(
        'toolbar1'                     => 'bold italic bullist numlist link unlink',
        'toolbar2'                     => '',
        'menubar'                      => false,
        'statusbar'                    => false,
        'paste_remove_styles'          => true,
        'paste_strip_class_attributes' => 'all',
        'valid_elements'               => 'p,br,strong/b,em/i,ul,ol,li,a[href|target|rel]',
    );
}

/**
 * Rangée repliable — même principe que l'accordéon front (voir
 * saito_faq_render_item_html(), frontend.php) : gagner de la place quand il
 * y a plusieurs questions. $open détermine l'état initial (voir
 * saito_faq_render_editor_ui(), qui ouvre uniquement la première ligne au
 * chargement) ; le pli/dépli lui-même est géré en JS (attribut "hidden" du
 * corps + aria-expanded du bouton, voir assets/js/saito-faq-admin.js) plutôt
 * qu'en <details> natif, pour ne pas avoir deux boutons interactifs
 * imbriqués (bascule + suppression) dans un même <summary>.
 */
function saito_faq_render_row_markup( $field_prefix, $number, $question = '', $answer = '', $group = '', $open = false ) {
    $editor_id   = 'saito_faq_answer_' . $number;
    $group_id    = $field_prefix . '_group_' . $number;
    $question_id = $field_prefix . '_question_' . $number;
    $title_id    = $field_prefix . '_row_title_' . $number;
    $body_id     = $field_prefix . '_row_body_' . $number;
    ?>
    <div class="saito-faq-row" role="group" aria-labelledby="<?php echo esc_attr( $title_id ); ?>">
        <div class="saito-faq-row-header">
            <button type="button" class="saito-faq-row-toggle" aria-expanded="<?php echo $open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $body_id ); ?>">
                <span class="saito-faq-row-title" id="<?php echo esc_attr( $title_id ); ?>">
                    <?php
                    /* translators: %d: numéro de la question dans la liste */
                    echo esc_html( sprintf( __( 'Question #%d', 'saito-faq' ), $number ) );
                    ?>
                </span>
                <span class="saito-faq-row-chevron" aria-hidden="true"></span>
            </button>
            <button type="button" class="saito-faq-remove-row" aria-label="<?php esc_attr_e( 'Delete this question', 'saito-faq' ); ?>">&times;</button>
        </div>
        <div class="saito-faq-row-body" id="<?php echo esc_attr( $body_id ); ?>" <?php echo $open ? '' : 'hidden'; ?>>
            <p class="saito-faq-field saito-faq-field-group">
                <label for="<?php echo esc_attr( $group_id ); ?>"><?php esc_html_e( 'Topic', 'saito-faq' ); ?> <span class="saito-faq-field-optional"><?php esc_html_e( '(optional)', 'saito-faq' ); ?></span></label>
                <input type="text" class="widefat" id="<?php echo esc_attr( $group_id ); ?>" list="saito-faq-themes-datalist" name="<?php echo esc_attr( $field_prefix ); ?>_group[]" value="<?php echo esc_attr( $group ); ?>" placeholder="<?php esc_attr_e( 'e.g. Shipping, Our fragrances…', 'saito-faq' ); ?>" />
                <p class="description"><?php esc_html_e( 'Give several questions the same topic to group them under one tab on the site. Leave empty for a simple accordion without tabs.', 'saito-faq' ); ?></p>
            </p>
            <p class="saito-faq-field">
                <label for="<?php echo esc_attr( $question_id ); ?>"><?php esc_html_e( 'Question', 'saito-faq' ); ?></label>
                <input type="text" class="widefat" id="<?php echo esc_attr( $question_id ); ?>" name="<?php echo esc_attr( $field_prefix ); ?>_question[]" value="<?php echo esc_attr( $question ); ?>" placeholder="<?php esc_attr_e( 'e.g. Do you ship internationally?', 'saito-faq' ); ?>" />
                <p class="description"><?php esc_html_e( 'As a customer might ask it. Displayed as a clickable heading.', 'saito-faq' ); ?></p>
            </p>
            <div class="saito-faq-field saito-faq-field-answer">
                <label for="<?php echo esc_attr( $editor_id ); ?>"><?php esc_html_e( 'Answer', 'saito-faq' ); ?></label>
                <p class="description"><?php esc_html_e( 'The text the customer will see. To add a link, use the link button in the toolbar.', 'saito-faq' ); ?></p>
                <?php
                wp_editor(
                    $answer,
                    $editor_id,
                    array(
                        'textarea_name' => $field_prefix . '_answer[]',
                        'textarea_rows' => 5,
                        'media_buttons' => false,
                        'teeny'         => false,
                        'quicktags'     => false,
                        'tinymce'       => saito_faq_editor_tinymce_settings(),
                    )
                );
                ?>
                <p class="saito-faq-char-count" data-editor="<?php echo esc_attr( $editor_id ); ?>"></p>
            </div>
        </div>
    </div>
    <?php
}

add_action( 'admin_enqueue_scripts', 'saito_faq_enqueue_admin_assets' );
function saito_faq_enqueue_admin_assets( $hook_suffix ) {
    if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'term.php', 'edit-tags.php' ), true ) ) {
        return;
    }

    // Garantit que wp.editor.initialize()/remove() sont disponibles en JS
    // même si aucune ligne n'est encore affichée au chargement (produit/
    // catégorie sans FAQ pour l'instant) : sans ligne existante, aucun
    // wp_editor() PHP n'est appelé plus bas, qui aurait sinon chargé ces
    // scripts lui-même — voir "Ajouter une question" dans
    // assets/js/saito-faq-admin.js.
    wp_enqueue_editor();

    saito_faq_enqueue_shared_style();
    wp_enqueue_script( 'saito-faq-admin', SAITO_FAQ_URL . 'assets/js/saito-faq-admin.js', array( 'editor' ), SAITO_FAQ_VERSION, true );
    wp_localize_script( 'saito-faq-admin', 'naviFaqAdminI18n', array(
        'group'            => __( 'Topic (optional)', 'saito-faq' ),
        'groupPlaceholder' => __( 'e.g. Shipping, Our fragrances…', 'saito-faq' ),
        'question'         => __( 'Question', 'saito-faq' ),
        'answer'           => __( 'Answer', 'saito-faq' ),
        'remove'           => __( 'Delete this question', 'saito-faq' ),
        /* translators: %d sera remplacé par le numéro de la question (JS, voir assets/js/saito-faq-admin.js). */
        'questionNumber'   => __( 'Question #%d', 'saito-faq' ),
        // Annoncées via la zone de statut (WCAG 4.1.3), voir
        // saito_faq_render_editor_ui() (.saito-faq-status) ci-dessus.
        'rowAdded'         => __( 'Question added.', 'saito-faq' ),
        'rowRemoved'       => __( 'Question deleted.', 'saito-faq' ),
        'confirmRemove'    => __( 'Delete this question? This action cannot be undone.', 'saito-faq' ),
        'questionPlaceholder' => __( 'e.g. Do you ship internationally?', 'saito-faq' ),
        /* translators: %d sera remplacé par le nombre de mots de la réponse. */
        'wordCount_good'    => __( '%d words: ideal length for a Google snippet.', 'saito-faq' ),
        /* translators: %d sera remplacé par le nombre de mots de la réponse. */
        'wordCount_warning' => __( '%d words: a little long, try to keep it concise.', 'saito-faq' ),
        /* translators: %d sera remplacé par le nombre de mots de la réponse. */
        'wordCount_danger'  => __( '%d words: too long for a good Google snippet (40 words max recommended).', 'saito-faq' ),
        'duplicateChooseTarget' => __( 'Select at least one destination.', 'saito-faq' ),
        'duplicateConfirm'      => __( 'Replace the FAQs of the selected destinations with these?', 'saito-faq' ),
        'duplicateInProgress'   => __( 'Duplicating…', 'saito-faq' ),
        'duplicateError'        => __( 'An error occurred, please try again.', 'saito-faq' ),
        'importInvalidJson'  => __( 'Invalid JSON: check the format you pasted.', 'saito-faq' ),
        'importEmpty'        => __( 'No valid question found in this JSON.', 'saito-faq' ),
        'importConfirm'      => __( 'Replace all the current questions in the form with the imported ones?', 'saito-faq' ),
        /* translators: %d sera remplacé par le nombre de questions importées. */
        'importSuccess'      => __( '%d question(s) imported. Remember to save to keep this result.', 'saito-faq' ),
        'exportEmpty'        => __( 'No questions to export yet.', 'saito-faq' ),
        'importFileError'    => __( 'Unable to read this file.', 'saito-faq' ),
    ) );
    wp_localize_script( 'saito-faq-admin', 'naviFaqEditorSettings', array(
        // Doit rester en phase avec saito_faq_editor_tinymce_settings() —
        // même barre d'outils, que la ligne vienne du serveur (wp_editor())
        // ou d'un clic sur "Ajouter une question" (wp.editor.initialize()).
        'tinymce'      => saito_faq_editor_tinymce_settings(),
        'quicktags'    => false,
        'mediaButtons' => false,
    ) );
}
