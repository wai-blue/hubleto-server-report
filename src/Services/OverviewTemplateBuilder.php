<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Services;

use Hubleto\App\Community\Documents\Models\Template;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Builds the Twig template of the monthly server overview from DefaultTemplates/MonthlyOverview.twig and the options
 * chosen in the template builder (route server-report/monthly-overview-template), and stores it as a template
 * of the Documents app. GenerateMonthlyOverview uses the newest template with `used_for` = USED_FOR.
 */
class OverviewTemplateBuilder extends \Hubleto\Erp\Core
{
  /** Value of `used_for` of the templates of the monthly server overview (Documents app). */
  public const USED_FOR = 'server-monthly-overview';

  /** Sections of the template which can be left out (markers {# section:... #} in the source). */
  public const SECTIONS = ['server_details', 'location', 'provider', 'health', 'health_history', 'stack', 'activities'];

  /** Maximum length of texts entered in the builder. */
  public const MAX_TEXT_LENGTH = 1000;

  /**
   * Default options of the builder.
   *
   * @return array{name: string, title: string, headerText: string, footerText: string, accentColor: string, sections: array<int, string>}
   */
  public function defaultOptions(): array
  {
    return [
      'name' => $this->translate('Monthly server overview'),
      'title' => $this->translate('Monthly server overview'),
      'headerText' => '',
      'footerText' => '',
      'accentColor' => '#0ea5e9',
      'sections' => self::SECTIONS,
    ];
  }

  /**
   * Builds the content of the template.
   *
   * @param array $options Options of the builder, see defaultOptions(). Missing options get the default values.
   *
   * @throws GeneralException If an option is not valid.
   *
   * @return string Twig template.
   */
  public function build(array $options): string
  {
    $options = $this->validate($options);

    $file = __DIR__ . '/../DefaultTemplates/MonthlyOverview.twig';
    $content = is_file($file) ? (string) file_get_contents($file) : '';
    if ($content === '') throw new GeneralException('Source of the template was not found.');

    // the comment at the beginning describes the source, not the built template
    $content = (string) preg_replace('/^\{#.*?#\}\s*/s', '', $content);

    $sections = $options['sections'];
    if ($options['headerText'] !== '') $sections[] = 'header_text';
    if ($options['footerText'] !== '') $sections[] = 'footer_text';

    // removes sections which were not selected, then the markers of the others
    $content = (string) preg_replace_callback(
      '/\{# section:([a-z_]+) #\}(.*?)\{# endsection:\1 #\}\n?/s',
      fn($m) => in_array($m[1], $sections, true) ? $m[2] . "\n" : '',
      $content
    );

    return strtr($content, [
      '[[TITLE]]' => $this->escape($options['title']),
      '[[HEADER_TEXT]]' => nl2br($this->escape($options['headerText'])),
      '[[FOOTER_TEXT]]' => nl2br($this->escape($options['footerText'])),
      '[[ACCENT_COLOR]]' => $options['accentColor'],
    ]);
  }

  /**
   * Builds the template and stores it as a new template of the Documents app.
   *
   * @param array $options Options of the builder, see defaultOptions().
   *
   * @throws GeneralException If an option is not valid.
   *
   * @return array{id: int, name: string} The created template.
   */
  public function createTemplate(array $options): array
  {
    $options = $this->validate($options);

    /** @var Template $mTemplate */
    $mTemplate = $this->getModel(Template::class);
    $template = $mTemplate->record->recordCreate([
      'name' => $options['name'],
      'used_for' => self::USED_FOR,
      'content' => $this->build($options),
      'notes' => $this->translate('Template of the monthly server overview, created by the template builder of the Server report app.'),
    ]);

    return ['id' => (int) $template['id'], 'name' => $options['name']];
  }

  /**
   * Returns ID of the newest template of the monthly server overview, 0 if there is none.
   *
   * @return int
   */
  public function getTemplateId(): int
  {
    /** @var Template $mTemplate */
    $mTemplate = $this->getModel(Template::class);
    $template = $mTemplate->record->where('used_for', self::USED_FOR)->orderBy('id', 'desc')->first();
    return $template ? (int) $template->id : 0;
  }

  /**
   * Returns the templates of the monthly server overview, the newest (used for generating) first.
   *
   * @return array<int, array{id: int, name: string, notes: string}>
   */
  public function getTemplates(): array
  {
    /** @var Template $mTemplate */
    $mTemplate = $this->getModel(Template::class);
    return array_map(
      fn($t) => ['id' => (int) $t['id'], 'name' => (string) $t['name'], 'notes' => (string) ($t['notes'] ?? '')],
      $mTemplate->record->where('used_for', self::USED_FOR)->orderBy('id', 'desc')->get(['id', 'name', 'notes'])->toArray()
    );
  }

  /**
   * Validates the options and fills missing ones with the default values.
   *
   * @param array $options
   *
   * @throws GeneralException If an option is not valid.
   *
   * @return array{name: string, title: string, headerText: string, footerText: string, accentColor: string, sections: array<int, string>}
   */
  public function validate(array $options): array
  {
    $defaults = $this->defaultOptions();
    $valid = [];

    foreach (['name', 'title', 'headerText', 'footerText'] as $key) {
      $value = trim((string) ($options[$key] ?? $defaults[$key]));
      if (mb_strlen($value) > self::MAX_TEXT_LENGTH) {
        throw new GeneralException($this->translate('Texts can have at most 1000 characters.'));
      }
      $valid[$key] = $value;
    }
    if ($valid['name'] === '') $valid['name'] = $defaults['name'];
    if ($valid['title'] === '') $valid['title'] = $defaults['title'];

    $valid['accentColor'] = (string) ($options['accentColor'] ?? $defaults['accentColor']);
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $valid['accentColor'])) {
      throw new GeneralException($this->translate('The color must be in the format #RRGGBB.'));
    }

    $sections = is_array($options['sections'] ?? null) ? $options['sections'] : $defaults['sections'];
    $valid['sections'] = array_values(array_intersect(self::SECTIONS, $sections));

    return $valid;
  }

  /**
   * Escapes a text entered in the builder for HTML. Braces are escaped too, so that the text can not contain Twig code.
   *
   * @param string $text
   *
   * @return string
   */
  private function escape(string $text): string
  {
    return strtr(htmlspecialchars($text, ENT_QUOTES), ['{' => '&#123;', '}' => '&#125;']);
  }

}
