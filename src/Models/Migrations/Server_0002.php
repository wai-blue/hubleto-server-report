<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Helper;
use Hubleto\Framework\Migration;

// Unique identifier of the server, used e.g. by the server status script (Controllers\Api\ServerStatus).
// Existing servers get it here, new servers in Server::onAfterCreate().
class Server_0002 extends Migration
{
  public function upgradeSchema(): void
  {
    $this->addColumn('servers', 'uid', 'varchar(64) NULL DEFAULT NULL', after: 'id');

    foreach ($this->db->fetchAll('select `id` from `servers` where `uid` is null') as $row) {
      $this->db->execute('update `servers` set `uid` = :uid where `id` = :id', ['uid' => Helper::generateUuidV4(), 'id' => (int) $row['id']]);
    }

    $this->addUnique('servers', 'uid');
  }

  public function downgradeSchema(): void
  {
    $this->dropColumn('servers', 'uid');
  }

  public function upgradeForeignKeys(): void
  {
  }

  public function downgradeForeignKeys(): void
  {
  }
}
