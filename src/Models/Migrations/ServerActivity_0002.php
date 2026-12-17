<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

// Attendees of the activity (JSON list of user ids), see the Activity model of the Calendar app.
class ServerActivity_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('servers_activities', 'attendees', 'text NULL DEFAULT NULL', after: 'id_owner');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('servers_activities', 'attendees');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
