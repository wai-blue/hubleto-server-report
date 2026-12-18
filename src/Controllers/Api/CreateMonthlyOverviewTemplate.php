<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers\Api;

use Hubleto\App\External\WaiBlue\ServerReport\Services\OverviewTemplateBuilder;

/**
 * Creates a template of the monthly server overview in the Documents app from the options of the template builder
 * (see Services\OverviewTemplateBuilder). The new template is used for generating monthly overviews from now on.
 */
class CreateMonthlyOverviewTemplate extends \Hubleto\Erp\Controllers\ApiController
{
  public array $parameters = [
    'options' => ['type' => 'object', 'required' => true, 'description' => 'Options of the template: name, title, headerText, footerText, accentColor (#RRGGBB), sections (list of: server_details, location, provider, health, health_history, stack, activities).'],
  ];

  /**
   * Creates the template.
   *
   * @return array{status: string, template: array{id: int, name: string}}
   */
  public function response(): array
  {
    /** @var OverviewTemplateBuilder $builder */
    $builder = $this->getService(OverviewTemplateBuilder::class);

    return [
      'status' => 'success',
      'template' => $builder->createTemplate($this->router()->urlParamAsArray('options')),
    ];
  }
}
