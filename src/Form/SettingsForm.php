<?php

declare(strict_types=1);

namespace Drupal\yg_feedback\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Settings for the "Feedback as a service" link.
 */
final class SettingsForm extends ConfigFormBase {

  public function getFormId(): string {
    return 'yg_feedback_settings';
  }

  protected function getEditableConfigNames(): array {
    return ['yg_feedback.settings'];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['help'] = [
      '#markup' => '<p>' . $this->t('The link opens the Government of Yukon "Feedback as a service" form. Responses reach the department through the Services Inventory, which matches the service name exactly. Place the "YG Feedback as a Service link" block where it should appear, usually just above the footer or near the copyright.') . '</p>',
    ];

    $form['service_name'] = [
      '#type' => 'details',
      '#title' => $this->t('Service name'),
      '#open' => TRUE,
      '#description' => $this->t('Exactly as in the Services Inventory: no extra spaces, words or punctuation. The link is hidden while the English name is empty.'),
    ];
    $form['service_name']['en'] = [
      '#type' => 'textfield',
      '#title' => $this->t('English (the inventory\'s Title)'),
      '#config_target' => 'yg_feedback.settings:service_name.en',
    ];
    $form['service_name']['fr'] = [
      '#type' => 'textfield',
      '#title' => $this->t('French (the inventory\'s French service title)'),
      '#description' => $this->t('If empty, French pages send the English name.'),
      '#config_target' => 'yg_feedback.settings:service_name.fr',
    ];

    $form['style'] = [
      '#type' => 'radios',
      '#title' => $this->t('Style'),
      '#options' => [
        'minimal' => $this->t('Minimal: "Submit website feedback", usually near the copyright'),
        'detailed' => $this->t('Detailed: thumbs up and down, "Tell us about your experience using this digital service" and a short explanation'),
      ],
      '#config_target' => 'yg_feedback.settings:style',
    ];
    $form['open_mode'] = [
      '#type' => 'radios',
      '#title' => $this->t('How the form opens'),
      '#options' => [
        'new_tab' => $this->t('New tab'),
        'same_tab' => $this->t('Same tab: the form replaces this page (people come back with the browser\'s Back button)'),
        'popup' => $this->t('Popup window, with this page dimmed until it closes (a new tab on phones). Not recommended.'),
        'modal' => $this->t('Modal: in a dialog over this page'),
      ],
      '#description' => $this->t('Government of Yukon guidance is not to use popup windows. The modal needs the form\'s server to allow framing by this site: forms2.service.yukon.ca doesn\'t yet (it sends X-Frame-Options: SAMEORIGIN), and the dialog would stay blank. Without JavaScript, or if a popup is blocked, the popup and modal open the form in a new tab.'),
      '#config_target' => 'yg_feedback.settings:open_mode',
    ];
    $form['send_referrer'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send the address of the page the link was on (url_referrer)'),
      '#description' => $this->t('Without the query string or fragment.'),
      '#config_target' => 'yg_feedback.settings:send_referrer',
    ];

    $form['advanced'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced'),
    ];
    $form['advanced']['form_url_en'] = [
      '#type' => 'url',
      '#title' => $this->t('English form address'),
      '#config_target' => 'yg_feedback.settings:form_url.en',
    ];
    $form['advanced']['form_url_fr'] = [
      '#type' => 'url',
      '#title' => $this->t('French form address'),
      '#description' => $this->t('Without onlineService or url_referrer: the link adds them.'),
      '#config_target' => 'yg_feedback.settings:form_url.fr',
    ];
    $form['advanced']['css_class'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Extra CSS classes'),
      '#description' => $this->t('Space-separated, added to the link\'s wrapper for the theme to style. See the module\'s README.md for the classes and CSS custom properties it provides.'),
      '#config_target' => 'yg_feedback.settings:css_class',
    ];

    return parent::buildForm($form, $form_state);
  }

}
