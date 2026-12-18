<?php declare(strict_types=1);

namespace Hubleto\App\External\WaiBlue\ServerReport\Automats\Triggers;

use Hubleto\App\Community\Automat\Services\Runner;
use Hubleto\App\External\WaiBlue\ServerReport\Models\HealthStatus;
use Hubleto\App\External\WaiBlue\ServerReport\Services\Health;

/**
 * Trigger `onServerStateChange`: the state of a server (overall status of its latest health check) changed.
 * The event is fired by HealthStatus::onAfterCreate(), e.g. when the server status script sends a status.
 *
 * Conditions and actions get:
 *   - `updatedRecord` (with `updatedModel` = HealthStatus): the latest health check of the server, with the relation SERVER
 *     and the extra field `previous_overall` (state before the change).
 *   - `state`: previous and current state of the server (numbers and labels).
 *
 * Registered in Integrations/Automat.php of the app (Automat Services\Integrations::addTrigger()). Used only when the Automat app is enabled.
 */
class OnServerStateChange extends \Hubleto\Framework\EventListener implements \Hubleto\Framework\Interfaces\EventListenerInterface
{
  const TRIGGER = 'onServerStateChange';

  /**
   * Runs automats of the trigger.
   *
   * @param array $healthStatus Latest health check of the server (record of HealthStatus).
   * @param int $previousOverall State of the server before the change (HealthStatus::OVERALL_*).
   *
   * @return void
   */
  public function onServerStateChange(array $healthStatus, int $previousOverall): void
  {
    $idHealthStatus = (int) ($healthStatus['id'] ?? 0);
    if ($idHealthStatus <= 0) return;

    /** @var Runner $runner */
    $runner = $this->getService(Runner::class);

    /** @var Health $health */
    $health = $this->getService(Health::class);

    $record = $runner->loadRecord(HealthStatus::class, $idHealthStatus, $healthStatus);
    $record['previous_overall'] = $previousOverall;

    $runner->run(self::TRIGGER, '', [
      'updatedModel' => HealthStatus::class,
      'updatedRecord' => $record,
      'state' => [
        'previous' => $previousOverall,
        'previousLabel' => $health->label($previousOverall),
        'current' => (int) ($record['overall'] ?? 0),
        'currentLabel' => $health->label((int) ($record['overall'] ?? 0)),
      ],
    ]);
  }

}
