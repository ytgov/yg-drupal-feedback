<?php

declare(strict_types=1);

namespace Drupal\yg_feedback\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\UrlHelper;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Language\LanguageInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * The "Feedback as a service" link, as set in yg_feedback.settings.
 *
 * Renders nothing until the service name is set.
 */
#[Block(
  id: 'yg_feedback_link',
  admin_label: new TranslatableMarkup('YG Feedback as a Service link'),
  category: new TranslatableMarkup('YG'),
)]
final class FeedbackLinkBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * How the form can open (yg_feedback.settings:open_mode).
   */
  private const OPEN_MODES = ['new_tab', 'same_tab', 'popup', 'modal'];

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LanguageManagerInterface $languageManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('config.factory'),
      $container->get('language_manager'),
    );
  }

  /**
   * The form's address for a service: $base with onlineService first.
   *
   * The page address (url_referrer) is added in the browser, so the block
   * can be cached per language rather than per page.
   */
  public static function formUrl(string $base, string $service): string {
    $parsed = UrlHelper::parse($base);
    $query = ['onlineService' => $service] + $parsed['query'];
    return $parsed['path'] . '?' . UrlHelper::buildQuery($query);
  }

  public function build(): array {
    $config = $this->configFactory->get('yg_feedback.settings');
    $langcode = $this->languageManager->getCurrentLanguage(LanguageInterface::TYPE_INTERFACE)->getId();
    // Other languages use the English form and name.
    if ($langcode !== 'fr') {
      $langcode = 'en';
    }
    $service = trim((string) ($config->get("service_name.$langcode") ?: $config->get('service_name.en')));
    $base = trim((string) ($config->get("form_url.$langcode") ?: $config->get('form_url.en')));

    $build = [];
    if ($service !== '' && $base !== '') {
      $classes = array_filter(array_map([Html::class, 'getClass'], preg_split('/\s+/', (string) $config->get('css_class')) ?: []));
      $build = [
        '#theme' => 'yg_feedback_link',
        '#style' => $config->get('style') === 'detailed' ? 'detailed' : 'minimal',
        '#url' => self::formUrl($base, $service),
        '#open_mode' => in_array($config->get('open_mode'), self::OPEN_MODES, TRUE) ? $config->get('open_mode') : 'new_tab',
        '#send_referrer' => (bool) $config->get('send_referrer'),
        '#attributes' => ['class' => array_values($classes)],
        '#attached' => ['library' => ['yg_feedback/feedback']],
      ];
    }
    CacheableMetadata::createFromObject($config)
      ->addCacheContexts(['languages:' . LanguageInterface::TYPE_INTERFACE])
      ->applyTo($build);
    return $build;
  }

}
