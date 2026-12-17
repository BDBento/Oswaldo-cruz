<?php

/**
 * Funções do tema Oswaldo Cruz
 */

if (! defined('ABSPATH')) {
  exit;
}

/* =========================
   Setup do tema
========================= */
function oswaldocruz_setup()
{
  add_theme_support('title-tag');
  add_theme_support('post-thumbnails');

  add_theme_support('custom-logo', array(
    'height'      => 58,
    'width'       => 325,
    'flex-height' => true,
    'flex-width'  => true,
  ));

  register_nav_menus(array(
    'menu-principal' => __('Menu Principal', 'oswaldocruz'),
  ));
}
add_action('after_setup_theme', 'oswaldocruz_setup');

/* =========================
   Enfileirar CSS/JS
========================= */
function oswaldocruz_scripts()
{
  $theme_version = wp_get_theme()->get('Version');


  // Bootstrap 5.3 (CDN)
  wp_enqueue_style(
    'bootstrap',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
    array(),
    '5.3.3'
  );

  // CSS do tema
  wp_enqueue_style('oswaldocruz-style', get_stylesheet_uri(), array('bootstrap'), $theme_version);
  wp_enqueue_style('oswaldocruz-fonts', get_theme_file_uri('/assets/css/fonts.css'), array(), filemtime(get_theme_file_path('/assets/css/fonts.css')));
  wp_enqueue_style('oswaldocruz-header', get_theme_file_uri('/assets/css/header.css'), array('oswaldocruz-fonts'), filemtime(get_theme_file_path('/assets/css/header.css')));
  wp_enqueue_style('oswaldocruz-footer', get_theme_file_uri('/assets/css/footer.css'), array('oswaldocruz-fonts'), filemtime(get_theme_file_path('/assets/css/footer.css')));
  wp_enqueue_style('oswaldocruz-main', get_theme_file_uri('/assets/css/main.css'), array('oswaldocruz-fonts'), filemtime(get_theme_file_path('/assets/css/main.css')));

  // Bootstrap JS (bundle com Popper)
  wp_enqueue_script(
    'bootstrap',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
    array(),
    '5.3.3',
    true
  );

  // JS do tema (sem jQuery)
  wp_enqueue_script(
    'oswaldocruz-main',
    get_theme_file_uri('/assets/js/main.js'),
    array('bootstrap'),
    filemtime(get_theme_file_path('/assets/js/main.js')),
    true
  );
}
add_action('wp_enqueue_scripts', 'oswaldocruz_scripts');

/**
 * Identifica o item Convênios do menu principal.
 *
 * @param WP_Post $item Item do menu.
 * @return bool
 */
function oswaldocruz_is_convenios_menu_item($item)
{
  return isset($item->title)
    && 'convenios' === sanitize_title(wp_strip_all_tags($item->title));
}

/**
 * Faz o item Convênios apontar para a seção correspondente da página inicial.
 *
 * @param array   $atts Atributos do link.
 * @param WP_Post $item Item do menu.
 * @param object  $args Argumentos do menu.
 * @return array
 */
function oswaldocruz_convenios_menu_link($atts, $item, $args)
{
  if (
    empty($args->theme_location)
    || 'menu-principal' !== $args->theme_location
    || ! oswaldocruz_is_convenios_menu_item($item)
  ) {
    return $atts;
  }

  $atts['href'] = is_front_page() ? '#convenios' : home_url('/#convenios');
  unset($atts['aria-current']);

  return $atts;
}
add_filter('nav_menu_link_attributes', 'oswaldocruz_convenios_menu_link', 10, 3);

/**
 * Impede que a seção Convênios seja marcada como outra página atual da Home.
 *
 * @param string[] $classes Classes do item do menu.
 * @param WP_Post  $item Item do menu.
 * @param object   $args Argumentos do menu.
 * @return string[]
 */
function oswaldocruz_convenios_menu_classes($classes, $item, $args)
{
  if (
    empty($args->theme_location)
    || 'menu-principal' !== $args->theme_location
    || ! oswaldocruz_is_convenios_menu_item($item)
  ) {
    return $classes;
  }

  $current_classes = array(
    'current-menu-item',
    'current_page_item',
    'current-menu-ancestor',
    'current_page_ancestor',
    'current-menu-parent',
    'current_page_parent',
  );

  return array_values(array_diff($classes, $current_classes));
}
add_filter('nav_menu_css_class', 'oswaldocruz_convenios_menu_classes', 10, 3);

/* =========================
   Admin bar (opcional)
========================= */
add_action('init', function () {
  if (is_user_logged_in()) {
    show_admin_bar(true);
  }
});


/* ============================
   Fale Conosco – Envio de Email
============================ */

add_action('admin_post_nopriv_fale_conosco_enviar', 'handle_fale_conosco');
add_action('admin_post_fale_conosco_enviar', 'handle_fale_conosco');

function handle_fale_conosco()
{
  $nonce = isset($_POST['fale_conosco_nonce_field'])
    ? sanitize_text_field(wp_unslash($_POST['fale_conosco_nonce_field']))
    : '';

  // Segurança (nonce)
  if (! wp_verify_nonce($nonce, 'fale_conosco_nonce')) {
    wp_die('Falha de segurança.');
  }

  // Sanitização
  $nome     = isset($_POST['nome']) ? sanitize_text_field(wp_unslash($_POST['nome'])) : '';
  $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
  $mensagem = isset($_POST['mensagem']) ? sanitize_textarea_field(wp_unslash($_POST['mensagem'])) : '';

  if (empty($nome) || ! is_email($email) || empty($mensagem)) {
    wp_die('Todos os campos são obrigatórios.');
  }

  // Destinatário e assunto
  $to      = 'contato@oswaldocruzms.ms.gov.br';
  $subject = 'Fale Conosco / Dúvidas';

  // Corpo do email
  $body = "Nova mensagem recebida pelo site:\n\n";
  $body .= "Nome: {$nome}\n";
  $body .= "E-mail: {$email}\n\n";
  $body .= "Mensagem:\n{$mensagem}\n";

  // Headers
  $headers = array(
    'Content-Type: text/plain; charset=UTF-8',
    'Reply-To: ' . $nome . ' <' . $email . '>',
  );

  // Envio
  $sent = wp_mail($to, $subject, $body, $headers);

  // Redirect com âncora (não sobe a página)
  $ref = wp_get_referer();
  if (! $ref) {
    $ref = home_url('/');
  }

  $url = add_query_arg('enviado', $sent ? 'sucesso' : 'erro', $ref);
  $url .= '#contatos-form-sucesso';

  wp_safe_redirect($url);
  exit;
}



/* ============================
   Dúvidas (Home) – Envio de Email
============================ */
add_action('admin_post_nopriv_duvida_home_enviar', 'handle_duvida_home');
add_action('admin_post_duvida_home_enviar', 'handle_duvida_home');

function handle_duvida_home()
{
  $nonce = isset($_POST['duvida_home_nonce_field'])
    ? sanitize_text_field(wp_unslash($_POST['duvida_home_nonce_field']))
    : '';

  if (! wp_verify_nonce($nonce, 'duvida_home_nonce')) {
    wp_die('Falha de segurança.');
  }

  $email    = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
  $mensagem = isset($_POST['mensagem']) ? sanitize_textarea_field(wp_unslash($_POST['mensagem'])) : '';

  if (! is_email($email) || empty($mensagem)) {
    wp_die('Todos os campos são obrigatórios.');
  }

  $to      = 'contato@oswaldocruzms.ms.gov.br';
  $subject = 'Dúvidas (Home)';

  $body = "
  Nova dúvida recebida pela HOME:

  E-mail: {$email}

  Mensagem:
  {$mensagem}
  ";

  $headers = array(
    'Content-Type: text/plain; charset=UTF-8',
    'Reply-To: <' . $email . '>',
  );

  $sent = wp_mail($to, $subject, $body, $headers);

  $ref = wp_get_referer();
  if (! $ref) {
    $ref = home_url('/');
  }

  $url = add_query_arg('duvida', $sent ? 'sucesso' : 'erro', $ref);

  // garante que volta para o formulário (âncora)
  $url .= '#duvida-home';

  wp_safe_redirect($url);
  exit;
}
