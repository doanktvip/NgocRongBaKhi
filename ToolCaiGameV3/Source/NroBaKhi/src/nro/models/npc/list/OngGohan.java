package nro.models.npc.list;

import nro.consts.ConstNpc;
import nro.repositories.PlayerRepository;
import nro.models.item.Item;
import nro.services.map.NpcService;
import nro.models.npc.Npc;
import nro.models.player.Player;
import nro.services.InventoryService;
import nro.services.ItemService;
import nro.services.PetService;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.func.Input;
import nro.services.ShopService;
import nro.utils.Util;

public class OngGohan extends Npc {

    public OngGohan(int mapId, int status, int cx, int cy, int tempId, int avartar) {
        super(mapId, status, cx, cy, tempId, avartar);
    }

    @Override
    public void openBaseMenu(Player player) {
        if (canOpenNpc(player)) {
            if (!TaskService.gI().checkDoneTaskTalkNpc(player, this)) {
                createOtherMenu(player, ConstNpc.BASE_MENU,
                        "Con cố gắng theo Quy Lão Kame học thành tài, đừng lo lắng cho ta.",
                        "Nhập mã\nquà tặng");
            }
        }
    }

    @Override
    public void confirmMenu(Player player, int select) {
        if (canOpenNpc(player)) {
            if (player.idMark.isBaseMenu()) {
                switch (select) {
                    case 0 -> {
                        Input.gI().createFormGiftCode(player);
                    }
                }
            }
        }
    }
}
