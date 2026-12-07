<?php

declare(strict_types=1);

namespace Drupal\yg_feedback\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Hook implementations for yg_feedback.
 */
final class YgFeedbackHooks {

  use StringTranslationTrait;

  public function __construct(
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_runtime_requirements().
   *
   * Warns while the service name is missing: the link doesn't show then.
   */
  #[Hook('runtime_requirements')]
  public function runtimeRequirements(): array {
    $config = $this->configFactory->get('yg_feedback.settings');
    $missing = [];
    foreach (['en' => 'English', 'fr' => 'French'] as $langcode => $language) {
      if (trim((string) $config->get("service_name.$langcode")) === '') {
        $missing[] = $language;
      }
    }
    if (!$missing) {
      return [];
    }
    return [
      'yg_feedback' => [
        'title' => $this->t('YG Feedback as a Service for Drupal'),
        'value' => $this->t('No service name (@languages)', ['@languages' => implode(', ', $missing)]),
        'description' => $this->t('Set the service name, exactly as in the Services Inventory, on the <a href=":url">YG Feedback as a Service for Drupal settings</a>. Without the English name the link isn\'t shown; without the French one, French pages send the English name.', [
          ':url' => Url::fromRoute('yg_feedback.settings')->toString(),
        ]),
        'severity' => RequirementSeverity::Warning,
      ],
    ];
  }

}
