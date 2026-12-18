<?php

namespace Hubleto\App\External\WaiBlue\ServerReport\Models\RecordManagers;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Threshold extends \Hubleto\Erp\RecordManager
{
  public $table = 'servers_thresholds';

  /** @return BelongsTo<Server, covariant Threshold> */
  public function SERVER(): BelongsTo
  {
    return $this->belongsTo(Server::class, 'id_server', 'id');
  }

}
