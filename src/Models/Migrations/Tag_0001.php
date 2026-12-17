<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class Tag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_tags');
    $this->createTable('servers_tags', [
      'id' => 'int(8) primary key auto_increment',
      'name' => 'varchar(255)',
      'color' => 'char(10)',
    ], ['id']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_tags');
  }

  public function upgradeForeignKeys(): void
  {
    // this table has no foreign keys
  }

  public function downgradeForeignKeys(): void
  {
    // this table has no foreign keys
  }
}
