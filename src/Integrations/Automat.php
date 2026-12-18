<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Integrations;

use Hubleto\App\Community\Automat\Automats\Actions\SendEmailToAdministrator;
use Hubleto\App\Community\Automat\Automats\Evaluators\RecordCompare;
use Hubleto\App\External\WaiBlue\ServerReport\Automats\Triggers\OnServerStateChange;
use Hubleto\App\External\WaiBlue\ServerReport\Models\HealthStatus;

/**
 * Triggers and examples of automats (Automat app) provided by the Server report app.
 * Initialized by the Automat app when it needs it. See Hubleto\App\Community\Automat\Services\Integrations for the formats.
 */
class Automat extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers triggers and examples of automats in the Automat manager.
   *
   * @param \Hubleto\Erp\App $app The Server report app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Automat\Services\Integrations */
    $automatIntegrations = $this->getService(\Hubleto\App\Community\Automat\Services\Integrations::class);

    $states = '0 = ' . $this->app->translate('Unknown') . ', 1 = ' . $this->app->translate('OK') . ', 2 = ' . $this->app->translate('Warning')
      . ', 3 = ' . $this->app->translate('Critical') . ', 4 = ' . $this->app->translate('Down');

    $automatIntegrations->addTrigger($this->app, [
      'trigger' => OnServerStateChange::TRIGGER,
      'listener' => OnServerStateChange::class,
      'title' => $this->app->translate('State of a server changes'),
      'icon' => 'fas fa-server',
      'description' => $this->app->translate(
        'The state of a server (overall status of its latest health check) changes, e.g. when the server status script '
        . 'sends a status exceeding a threshold. Conditions and actions get the latest health check with the server '
        . 'and the previous state.'
      ),
      'summary' => $this->app->translate('the state of a server changes'),
      'fields' => [
        [ 'value' => 'overall', 'label' => $this->app->translate('State') . ' (overall): ' . $states ],
        [ 'value' => 'previous_overall', 'label' => $this->app->translate('Previous state') . ' (previous_overall): ' . $states ],
        [ 'value' => 'id_server', 'label' => $this->app->translate('Server ID') . ' (id_server)' ],
        [ 'value' => 'SERVER.name', 'label' => $this->app->translate('Server > Name') . ' (SERVER.name)' ],
        [ 'value' => 'SERVER.id_customer', 'label' => $this->app->translate('Server > Customer ID') . ' (SERVER.id_customer)' ],
        [ 'value' => 'SERVER.id_owner', 'label' => $this->app->translate('Server > Responsible administrator ID') . ' (SERVER.id_owner)' ],
        [ 'value' => 'datetime_checked', 'label' => $this->app->translate('Checked at') . ' (datetime_checked)' ],
        [ 'value' => 'note', 'label' => $this->app->translate('Note') . ' (note)' ],
      ],
      'arguments' => [
        [ 'name' => 'state', 'description' => $this->app->translate('Previous and current state of the server: numbers (previous, current) and labels (previousLabel, currentLabel).') ],
      ],
      'noConditionsText' => $this->app->translate('No conditions yet. Without conditions, the actions run every time the state of any server changes.'),
    ]);

    $automatIntegrations->addExample($this->app, [
      'name' => $this->app->translate('Notify administrator about critical servers'),
      'title' => $this->app->translate('Send an email to the administrator when a server becomes critical or down'),
      'description' => $this->app->translate(
        'When the state of a server changes to Critical or Down (e.g. a threshold is exceeded), all administrators receive '
        . 'an email with the health check: server, state, previous state and the exceeded thresholds in the note.'
      ),
      'trigger' => OnServerStateChange::TRIGGER,
      'model' => '',
      'conditions' => [
        [ 'evaluator' => RecordCompare::class, 'arguments' => [ 'column' => 'overall', 'operator' => '>=', 'value' => (string) HealthStatus::OVERALL_CRITICAL ] ],
      ],
      'actions' => [
        [
          'action' => SendEmailToAdministrator::class,
          'arguments' => [
            'subject' => $this->app->translate('State of a server changed'),
          ],
        ],
      ],
    ]);
  }

}
