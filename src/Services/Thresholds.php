<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Services;

use Hubleto\App\External\WaiBlue\ServerReport\Models\Threshold;

/**
 * Checks the status details of a server against its thresholds (Models\Threshold).
 */
class Thresholds extends \Hubleto\Erp\Core
{

  /**
   * Returns the overall status raised by the thresholds of the server which the status details exceed.
   * The overall status is never lowered: the result is the most severe of the given overall status
   * and the states of the exceeded thresholds. Metrics missing in the status details or not numeric are skipped.
   *
   * @param int $idServer ID of the server.
   * @param array<string, mixed> $status Status details, e.g. ['cpu_percent' => 95.2].
   * @param int $overall Overall status sent with the status details (HealthStatus::OVERALL_*).
   *
   * @return array{overall: int, exceeded: array<int, string>} Overall status and descriptions of the exceeded thresholds.
   */
  public function check(int $idServer, array $status, int $overall): array
  {
    /** @var Threshold $mThreshold */
    $mThreshold = $this->getModel(Threshold::class);
    $thresholds = $mThreshold->record
      ->where($mThreshold->table . '.id_server', $idServer)
      ->get()?->toArray() ?? [];

    /** @var Health $health */
    $health = $this->getService(Health::class);

    $exceeded = [];
    foreach ($thresholds as $threshold) {
      $metric = trim((string) ($threshold['metric'] ?? ''));
      if ($metric === '' || !isset($status[$metric]) || !is_numeric($status[$metric])) continue;

      $value = (float) $status[$metric];
      $min = $threshold['min_value'] ?? null;
      $max = $threshold['max_value'] ?? null;

      if ($min !== null && $value < (float) $min) {
        $state = (int) $threshold['overall_below_min'];
        $exceeded[] = $metric . ' = ' . $value . ' < ' . (float) $min . ': ' . $health->label($state);
      } else if ($max !== null && $value > (float) $max) {
        $state = (int) $threshold['overall_above_max'];
        $exceeded[] = $metric . ' = ' . $value . ' > ' . (float) $max . ': ' . $health->label($state);
      } else {
        continue;
      }

      $overall = max($overall, $state);
    }

    return ['overall' => $overall, 'exceeded' => $exceeded];
  }

}
