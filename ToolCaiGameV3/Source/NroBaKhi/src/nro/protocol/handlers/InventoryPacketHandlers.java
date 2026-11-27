package nro.protocol.handlers;

import java.io.IOException;
import nro.models.player.Player;
import nro.protocol.router.PacketRouter;
import nro.server.Maintenance;
import nro.services.ShopService;
import nro.services.Service;
import nro.systems.combine.CombineService;
import nro.services.func.TransactionService;
import nro.services.func.UseItem;
import nro.services.map.ItemMapService;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Handler điều phối các gói tin mua bán, trang bị, ép đồ và sử dụng vật phẩm:
 * - Cmd 6: Mua vật phẩm từ Shop (BuyItem)
 * - Cmd 7: Bán vật phẩm vào Shop (SellItem)
 * - Cmd -20: Nhặt vật phẩm rơi trên bản đồ (PickItemMap)
 * - Cmd -40: Tháo/mặc trang bị (ItemBagToBody)
 * - Cmd -41: Đọc mô tả chú giải (Caption)
 * - Cmd -43: Sử dụng/vứt vật phẩm (DoItem)
 * - Cmd -81: Hiển thị giao diện kết hợp đồ Bà Hạt Mít (Combine)
 */
public final class InventoryPacketHandlers {

    private static final Logger log = LoggerFactory.getLogger(InventoryPacketHandlers.class);

    private InventoryPacketHandlers() {
    }

    public static void register(PacketRouter router) {
        // Cmd 6: Mua item Shop
        router.register((byte) 6, true, (session, msg) -> {
            Player player = session.player;
            if (player == null || Maintenance.isRunning
                    || !PacketValidation.requireNotTrading(player)
                    || !PacketValidation.requireUnlocked(player)) {
                return;
            }
            byte typeBuy = msg.reader().readByte();
            int tempId = msg.reader().readShort();
            ShopService.gI().takeItem(player, typeBuy, tempId);
        });

        // Cmd 7: Bán item Shop
        router.register((byte) 7, true, (session, msg) -> {
            Player player = session.player;
            if (player == null || Maintenance.isRunning
                    || !PacketValidation.requireNotTrading(player)
                    || !PacketValidation.requireUnlocked(player)) {
                return;
            }
            byte action = msg.reader().readByte();
            if (action == 0) {
                ShopService.gI().showConfirmSellItem(player, msg.reader().readByte(), msg.reader().readShort());
            } else {
                ShopService.gI().sellItem(player, msg.reader().readByte(), msg.reader().readShort());
            }
        });

        // Cmd -20: Nhặt đồ rơi trên bản đồ
        router.register((byte) -20, true, (session, msg) -> {
            Player player = session.player;
            if (PacketValidation.requireAlive(player)) {
                int itemMapId = msg.reader().readShort();
                ItemMapService.gI().pickItem(player, itemMapId, false);
            }
        });

        // Cmd -40: Tháo mặc trang bị
        router.register((byte) -40, true, (session, msg) -> {
            Player player = session.player;
            if (PacketValidation.requireNotTrading(player)) {
                UseItem.gI().getItem(session, msg);
            }
        });

        // Cmd -41: Đọc caption vật phẩm
        router.register((byte) -41, false, (session, msg) -> {
            Service.gI().sendCaption(session, msg.reader().readByte());
        });

        // Cmd -43: Sử dụng vật phẩm / vứt vật phẩm
        router.register((byte) -43, true, (session, msg) -> {
            Player player = session.player;
            if (!PacketValidation.requireNotTrading(player) || !PacketValidation.requireUnlocked(player)) {
                return;
            }
            UseItem.gI().doItem(player, msg);
        });

        // Cmd -81: Xem thông tin ép đồ
        router.register((byte) -81, true, (session, msg) -> {
            Player player = session.player;
            if (player != null) {
                try {
                    msg.reader().readByte();
                    int count = msg.reader().readByte();
                    if (!PacketValidation.requireRange(count, 0, 20)) {
                        return;
                    }
                    int[] indexItem = new int[count];
                    for (int i = 0; i < count; i++) {
                        indexItem[i] = msg.reader().readByte();
                    }
                    CombineService.gI().showInfoCombine(player, indexItem);
                } catch (IOException ignored) {
                    log.warn("InventoryPacketHandler error showing combine info for player {}", player.id, ignored);
                }
            }
        });
    }
}
