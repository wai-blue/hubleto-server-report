<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Controllers\Api;

use Hubleto\App\External\WaiBlue\ServerReport\Models\HealthStatus;
use Hubleto\App\External\WaiBlue\ServerReport\Models\Server;
use Hubleto\App\External\WaiBlue\ServerReport\Models\StackItem;
use Hubleto\App\External\WaiBlue\ServerReport\Services\Health;
use Hubleto\App\External\WaiBlue\ServerReport\Services\Thresholds;
use Hubleto\Framework\Exceptions\GeneralException;

/**
 * Stores the status of a server: its health status and its current application stack. Called by monitoring scripts
 * on the servers via the Api app (`api/call`, with an API key), see the script in the tab "Server status script" of the server form.
 *
 * The server is identified by its uid (column `uid` of the servers, see Server::onAfterCreate()), not by its ID.
 * The time of the check is the time of the call and the author of the records is the user of the API key.
 * An application of the stack gets a new record only if its version differs from the current record of the same
 * application (case-insensitive name): the previous record becomes history (see StackItem::markOthersAsHistory()).
 * Applications which are not reported are not changed.
 */
class ServerStatus extends \Hubleto\Erp\Controllers\ApiController
{
  public bool $restAccessEnabled = true;

  /** Maximum number of status details stored with one health status. */
  public const MAX_STATUS_DETAILS = 50;

  /** Maximum length of a value of the status details. */
  public const MAX_STATUS_VALUE_LENGTH = 1000;

  /** Maximum number of applications in the application stack. */
  public const MAX_STACK_ITEMS = 50;

  /** Maximum length of the name and of the version of an application. */
  public const MAX_STACK_VALUE_LENGTH = 100;

  public array $parameters = [
    'serverUid' => ['type' => 'string', 'required' => true, 'description' => 'UID of the server (shown in the tab "Server status script" of the server).'],
    'overall' => ['type' => 'integer', 'enum' => [0, 1, 2, 3, 4], 'default' => 0, 'description' => 'Overall status: 0 = unknown, 1 = OK, 2 = warning, 3 = critical, 4 = down.'],
    'status' => ['type' => 'object', 'description' => 'Status details as key-value pairs with scalar values, e.g. {"uptime_days": 12.5, "cpu_percent": 7.1, "memory_percent": 43.2, "disk_percent": 61.0, "os_name": "Debian GNU/Linux 12 (bookworm)"}. Texts can have at most 1000 characters.'],
    'note' => ['type' => 'string', 'description' => 'Optional note.'],
    'applicationStack' => ['type' => 'object', 'description' => 'Current application stack: names of the applications and their versions, e.g. {"Nginx": "1.22.1", "PHP": "8.2.28"}.'],
  ];

  /**
   * Validates the parameters, stores the health status and updates the application stack in one transaction.
   * The overall status is raised by the thresholds of the server which the status details exceed (see Services\Thresholds).
   *
   * @throws GeneralException If a parameter is not valid or the server is not found.
   *
   * @return array{status: string, idHealthStatus: int, overall: int, exceededThresholds: array<int, string>, stackChanges: array<int, string>}
   */
  public function response(): array
  {
    $router = $this->router();

    $serverUid = trim($router->urlParamAsString('serverUid'));
    $overall = $router->urlParamAsInteger('overall', HealthStatus::OVERALL_UNKNOWN);
    $status = $router->urlParamAsArray('status');
    $note = trim($router->urlParamAsString('note'));
    $applicationStack = $this->validateApplicationStack($router->urlParamAsArray('applicationStack'));

    /** @var Health $health */
    $health = $this->getService(Health::class);
    if (!array_key_exists($overall, $health->labels())) {
      throw new GeneralException('Parameter `overall` is not valid.');
    }

    if (count($status) > self::MAX_STATUS_DETAILS) {
      throw new GeneralException('Parameter `status` can have at most ' . self::MAX_STATUS_DETAILS . ' details.');
    }

    foreach ($status as $key => $value) {
      if (!is_scalar($value) && $value !== null) {
        throw new GeneralException('Values of `status` must be scalar (detail `' . $key . '`).');
      }
      if (mb_strlen((string) $value) > self::MAX_STATUS_VALUE_LENGTH) {
        throw new GeneralException('Values of `status` can have at most ' . self::MAX_STATUS_VALUE_LENGTH . ' characters (detail `' . $key . '`).');
      }
    }

    /** @var Server $mServer */
    $mServer = $this->getModel(Server::class);

    // reading through prepareReadQuery() checks that the user of the API key may see the server
    $server = $serverUid === '' ? null : $mServer->record->prepareReadQuery()->where($mServer->table . '.uid', $serverUid)->first();
    if (!$server) {
      throw new GeneralException('Server was not found or the user of the API key has no access to it.');
    }
    $idServer = (int) $server->id;

    /** @var Thresholds $thresholds */
    $thresholds = $this->getService(Thresholds::class);
    $checked = $thresholds->check($idServer, $status, $overall);
    $overall = $checked['overall'];
    if (!empty($checked['exceeded'])) {
      $note = trim($note . "\n" . $this->translate('Exceeded thresholds') . ":\n" . implode("\n", $checked['exceeded']));
    }
    $exceededThresholds = $checked['exceeded'];

    /** @var HealthStatus $mHealthStatus */
    $mHealthStatus = $this->getModel(HealthStatus::class);

    return $mHealthStatus->record->getConnection()->transaction(function () use ($mHealthStatus, $idServer, $overall, $status, $note, $applicationStack, $exceededThresholds) {
      $healthStatus = $mHealthStatus->record->recordCreate([
        'id_server' => $idServer,
        'datetime_checked' => date('Y-m-d H:i:s'),
        'overall' => $overall,
        'status' => json_encode((object) $status),
        'note' => $note,
        'id_checked_by' => $this->authProvider()->getUserId(),
      ]);

      return [
        'status' => 'success',
        'idHealthStatus' => (int) $healthStatus['id'],
        'overall' => $overall,
        'exceededThresholds' => $exceededThresholds,
        'stackChanges' => $this->updateApplicationStack($idServer, $applicationStack),
      ];
    });
  }

  /**
   * Validates the application stack and normalizes it: names and versions are trimmed, applications without a version are skipped.
   *
   * @param array $applicationStack Value of the parameter `applicationStack`: [name => version].
   *
   * @throws GeneralException If the stack is not valid.
   *
   * @return array<string, string> [name => version]
   */
  protected function validateApplicationStack(array $applicationStack): array
  {
    if (count($applicationStack) > self::MAX_STACK_ITEMS) {
      throw new GeneralException('Parameter `applicationStack` can have at most ' . self::MAX_STACK_ITEMS . ' applications.');
    }

    $normalized = [];
    foreach ($applicationStack as $name => $version) {
      $name = trim((string) $name);
      if (!is_scalar($version) && $version !== null) {
        throw new GeneralException('Versions in `applicationStack` must be strings (application `' . $name . '`).');
      }
      $version = trim((string) $version);

      if ($name === '' || is_numeric($name) || mb_strlen($name) > self::MAX_STACK_VALUE_LENGTH || mb_strlen($version) > self::MAX_STACK_VALUE_LENGTH) {
        throw new GeneralException('Parameter `applicationStack` must be an object of application names and versions, at most ' . self::MAX_STACK_VALUE_LENGTH . ' characters each.');
      }

      if ($version !== '') $normalized[$name] = $version;
    }

    return $normalized;
  }

  /**
   * Adds a new current record to the application stack of the server for each application whose version changed
   * (or which is not in the stack yet).
   *
   * @param int $idServer ID of the server.
   * @param array<string, string> $applicationStack Validated stack, see validateApplicationStack().
   *
   * @return array<int, string> Names of the applications with a new record.
   */
  protected function updateApplicationStack(int $idServer, array $applicationStack): array
  {
    /** @var StackItem $mStackItem */
    $mStackItem = $this->getModel(StackItem::class);
    $t = $mStackItem->table;

    $changes = [];
    foreach ($applicationStack as $name => $version) {
      $current = $mStackItem->record
        ->where($t . '.id_server', $idServer)
        ->where($t . '.is_current', 1)
        ->whereRaw('lower(' . $t . '.name) = ?', [mb_strtolower($name)])
        ->orderBy($t . '.id', 'desc')
        ->first()
      ;

      if ($current && trim((string) $current->version) === $version) continue;

      $mStackItem->record->recordCreate([
        'id_server' => $idServer,
        'name' => $current ? (string) $current->name : $name,
        'version' => $version,
        'is_current' => 1,
        'note' => $this->translate('Detected by the server status script.'),
      ]);

      $changes[] = $name;
    }

    return $changes;
  }

}
