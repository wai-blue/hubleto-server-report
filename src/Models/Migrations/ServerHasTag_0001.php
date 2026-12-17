<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\Migrations;

use Hubleto\Framework\Migration;

class ServerHasTag_0001 extends Migration
{

  public function upgradeSchema(): void
  {
    $this->dropTable('servers_has_tags');
    $this->createTable('servers_has_tags', [
      'id' => 'int(8) primary key auto_increment',
      'id_server' => 'int(8) NULL default NULL',
      'id_tag' => 'int(8) NULL default NULL',
    ], ['id', 'id_server', 'id_tag']);
  }

  public function downgradeSchema(): void
  {
    $this->dropTable('servers_has_tags');
  }

  public function upgradeForeignKeys(): void
  {
    $this->addForeignKey('servers_has_tags', 'id_server', 'servers', onDelete: 'CASCADE');
    $this->addForeignKey('servers_has_tags', 'id_tag', 'servers_tags', onDelete: 'CASCADE');
  }

  public function downgradeForeignKeys(): void
  {
    $this->dropForeignKey('servers_has_tags', 'id_server');
    $this->dropForeignKey('servers_has_tags', 'id_tag');
  }
}
