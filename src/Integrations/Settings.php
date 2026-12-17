<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Integrations;

/**
 * Settings of the Server report app, shown in the Settings app. Initialized by the Settings app when it needs it.
 */
class Settings extends \Hubleto\Erp\Core
{

  protected \Hubleto\Erp\App $app;

  /**
   * Registers settings of the app in the Settings app.
   *
   * @param \Hubleto\Erp\App $app The Server report app.
   *
   * @return void
   */
  public function init(\Hubleto\Erp\App $app): void
  {
    $this->app = $app;

    /** @var \Hubleto\App\Community\Settings\Services\Integrations */
    $settingsIntegrations = $this->getService(\Hubleto\App\Community\Settings\Services\Integrations::class);
    $settingsIntegrations->addSetting($this->app, [
      'title' => $this->app->translate('Servers'),
      'icon' => 'fas fa-server',
      'url' => 'server-report/settings',
    ]);
    $settingsIntegrations->addSetting($this->app, [
      'title' => $this->app->translate('Server tags'),
      'icon' => 'fas fa-tags',
      'url' => 'server-report/tags',
    ]);
  }

}
