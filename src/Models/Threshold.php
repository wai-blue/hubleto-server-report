<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models;

use Hubleto\App\External\WaiBlue\ServerReport\Services\Health;
use Hubleto\Framework\Db\Column\Decimal;
use Hubleto\Framework\Db\Column\Integer;
use Hubleto\Framework\Db\Column\Lookup;
use Hubleto\Framework\Db\Column\Varchar;

/**
 * Threshold of a metric of a server (a key of the status details sent by the server status script, e.g. cpu_percent).
 * When the server status script sends a value below the minimum or above the maximum, the overall status of the server
 * is raised to the configured state (see Services\Thresholds). Edited in the tab "Thresholds" of the server form.
 */
class Threshold extends \Hubleto\Erp\Model
{
  public string $table = 'servers_thresholds';
  public string $recordManagerClass = RecordManagers\Threshold::class;
  public ?string $lookupSqlValue = '{%TABLE%}.metric';

  public array $relations = [
    'SERVER' => [ self::BELONGS_TO, Server::class, 'id_server', 'id' ],
  ];

  /**
   * Describes columns of the model.
   *
   * @return array
   */
  public function describeColumns(): array
  {
    /** @var Health $health */
    $health = $this->getService(Health::class);

    return array_merge(parent::describeColumns(), [
      'id_server' => (new Lookup($this, $this->translate('Server'), Server::class))->setFkOnDelete('CASCADE')->setRequired(),
      'metric' => (new Varchar($this, $this->translate('Metric')))->setRequired()->setDefaultVisible()
        ->setHint($this->translate('Key of the status details sent by the server status script, e.g. cpu_percent, memory_percent, disk_percent, load_avg.')),
      'min_value' => (new Decimal($this, $this->translate('Minimum')))->setDefaultVisible()
        ->setHint($this->translate('Empty = no minimum.')),
      'max_value' => (new Decimal($this, $this->translate('Maximum')))->setDefaultVisible()
        ->setHint($this->translate('Empty = no maximum.')),
      'overall_below_min' => (new Integer($this, $this->translate('State when below minimum')))->setDefaultVisible()
        ->setEnumValues($health->labels())->setDefaultValue(HealthStatus::OVERALL_WARNING),
      'overall_above_max' => (new Integer($this, $this->translate('State when above maximum')))->setDefaultVisible()
        ->setEnumValues($health->labels())->setDefaultValue(HealthStatus::OVERALL_CRITICAL),
    ]);
  }

  /**
   * Normalizes the record before it is created.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeCreate(array $record): array
  {
    return $this->emptyLimitsToNull(parent::onBeforeCreate($record));
  }

  /**
   * Normalizes the record before it is updated.
   *
   * @param array $record
   *
   * @return array
   */
  public function onBeforeUpdate(array $record): array
  {
    return $this->emptyLimitsToNull(parent::onBeforeUpdate($record));
  }

  /**
   * Stores empty limits as NULL (= no limit), otherwise they would be normalized to 0. Trims the metric.
   *
   * @param array $record
   *
   * @return array
   */
  private function emptyLimitsToNull(array $record): array
  {
    foreach (['min_value', 'max_value'] as $column) {
      if (array_key_exists($column, $record) && trim((string) $record[$column]) === '') $record[$column] = null;
    }
    if (isset($record['metric'])) $record['metric'] = trim((string) $record['metric']);
    return $record;
  }

}
