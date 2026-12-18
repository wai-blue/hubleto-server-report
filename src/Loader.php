<?php

namespace Hubleto\App\External\WaiBlue\ServerReport;

use Hubleto\App\External\WaiBlue\ServerReport\Services\DefaultData;

class Loader extends \Hubleto\Erp\App
{

  /**
   * Inits the app: adds routes. Integrations with other apps are in the Integrations folder. Must stay cheap, it runs on every request.
   *
   * @return void
   *
   */
  public function init(): void
  {
    parent::init();

    $this->getService(Routes::class)->init($this);

    // listener of the trigger of automats (Automat app)
    $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class)->addTriggerListener(Automats\Triggers\OnServerStateChange::TRIGGER, Automats\Triggers\OnServerStateChange::class);
  }

  /**
   * Installs the app: creates tables and seeds default data (workflow, report template, typical activities).
   * The seeding is idempotent and runs in both rounds, because `php hubleto app install` runs only round 1.
   *
   * @param int $round
   *
   * @return void
   *
   */
  public function installApp(int $round): void
  {
    if ($round == 1) {
      $modelClasses = [
        Models\Datacenter::class,
        Models\Provider::class,
        Models\Tag::class,
        Models\Server::class,
        Models\ServerHasTag::class,
        Models\StackItem::class,
        Models\Threshold::class,
        Models\HealthStatus::class,
        Models\ActivityTemplate::class,
        Models\ServerActivity::class,
        Models\ActivityReport::class,
      ];

      foreach ($modelClasses as $modelClass) {
        $this->getModel($modelClass)->upgradeSchema();
      }
    }

    if ($round == 1 || $round == 2) {
      /** @var DefaultData $defaultData */
      $defaultData = $this->getService(DefaultData::class);
      $defaultData->ensure();
    }
  }

  /**
   * Global search.
   *
   * @param array $expressions
   *
   * @return array
   *
   */
  public function search(array $expressions): array
  {
    /** @var Models\Server $mServer */
    $mServer = $this->getModel(Models\Server::class);
    $query = $mServer->record->prepareReadQuery();

    $query = $query->where(function ($q) use ($mServer, $expressions) {
      foreach ($expressions as $e) {
        $q->orWhere($mServer->table . '.name', 'like', '%' . $e . '%');
        $q->orWhere($mServer->table . '.description', 'like', '%' . $e . '%');
      }
    });

    $items = $query->limit(20)->get()?->toArray() ?? [];

    $results = [];
    foreach ($items as $item) {
      $results[] = [
        'id' => $item['id'],
        'label' => $item['name'],
        'url' => 'server-report/servers/' . $item['id'],
        'description' => $this->translate('Server'),
      ];
    }

    return $results;
  }

  /**
   * Creates demo data. Idempotent: records are found by their names first.
   *
   * @return void
   *
   */
  public function generateDemoData(): void
  {
    /** @var Services\DemoData $demo */
    $demo = $this->getService(Services\DemoData::class);
    $demo->generate();
  }

}
