package nro.services.func;

import nro.repositories.PlayerRepository;
import nro.models.item.Item;
import nro.models.player.Inventory;
import nro.models.player.Player;
import nro.network.Message;
import nro.services.ItemService;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.InventoryService;
import nro.utils.Logger;
import nro.utils.Util;
import java.util.ArrayList;
import java.util.List;
import nro.consts.ConstItem;
import nro.consts.ConstTrade;
import nro.models.bot.Bot;
import nro.server.Manager;
import nro.server.ServerManager;
import nro.shared.concurrency.PlayerLockManager;
import nro.shared.event.InMemoryEventBus;
import nro.shared.event.TradeCompletedEvent;
import org.slf4j.LoggerFactory;

/**
 *
 * @author By Mr Blue
 * 
 */

public class Trade {

    private static final org.slf4j.Logger log = LoggerFactory.getLogger(Trade.class);
    public static final int TIME_TRADE = ConstTrade.DEFAULT_TIME_TRADE_MS;
    public static final int QUANLITY_MAX = ConstTrade.QUANTITY_MAX;
    public static final int MAX_GOLD_TRADE_PER_TIME = ConstTrade.DEFAULT_MAX_GOLD_PER_TRADE;

    private Player player1;
    private Player player2;

    private long gold1Before;
    private long gold2Before;
    private List<Item> bag1Before;
    private List<Item> bag2Before;

    private List<Item> itemsBag1;
    private List<Item> itemsBag2;

    private List<Item> itemsTrade1;
    private List<Item> itemsTrade2;
    private int goldTrade1;
    private int goldTrade2;

    public byte accept;
    private TradeState state = TradeState.OPEN;

    private long lastTimeStart;
    private boolean start;
    private boolean locked1;
    private boolean locked2;
    private boolean accepted1;
    private boolean accepted2;
    private volatile boolean disposed;

    public Trade(Player pl1, Player pl2) {
        this.player1 = pl1;
        this.player2 = pl2;
        this.gold1Before = pl1.inventory.gold;
        this.gold2Before = pl2.inventory.gold;
        this.bag1Before = InventoryService.gI().copyItemsBag(player1);
        this.bag2Before = InventoryService.gI().copyItemsBag(player2);
        this.itemsBag1 = InventoryService.gI().copyItemsBag(player1);
        this.itemsBag2 = InventoryService.gI().copyItemsBag(player2);
        this.itemsTrade1 = new ArrayList<>();
        this.itemsTrade2 = new ArrayList<>();
        TransactionService.PLAYER_TRADE.put(pl1, this);
        TransactionService.PLAYER_TRADE.put(pl2, this);
    }

    public void openTabTrade() {
        player1.idMark.setAcpTrade(true);
        player2.idMark.setAcpTrade(true);
        this.lastTimeStart = System.currentTimeMillis();
        this.start = true;
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) player1.id);
            player2.sendMessage(msg);
            msg.cleanup();
            msg = new Message(-86);
            msg.writer().writeByte(1);
            msg.writer().writeInt((int) player2.id);
            player1.sendMessage(msg);
        } catch (Exception e) {
            log.warn("Khong the mo tab giao dich giua {} va {}", player1 != null ? player1.id : -1, player2 != null ? player2.id : -1, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public synchronized void addItemTrade(Player pl, byte index, int quantity) {
        if (disposed || !start || !state.canModifyItems() || accept > 0 || pl == null) {
            return;
        }
        if ((pl.equals(this.player1) && locked1) || (pl.equals(this.player2) && locked2)) {
            return;
        }
        if (pl.getSession().actived) {
            int maxGoldLimit = Manager.TRADE_MAX_GOLD_PER_TIME;
            if (index == -1) { // Giao dịch vàng
                if (quantity > maxGoldLimit || quantity < 0) {
                    Service.gI().sendThongBao(pl, "Số vàng giao dịch không được vượt quá " + maxGoldLimit + " vàng.");
                    sendUpdateGoldTrade(pl); // Cập nhật lại số vàng hiển thị về 0 hoặc giá trị hợp lệ
                    return;
                }
                if (pl.equals(this.player1)) {
                    goldTrade1 = quantity;
                } else {
                    goldTrade2 = quantity;
                }
            } else { // Giao dịch vật phẩm
                List<Item> bag = pl.equals(this.player1) ? itemsBag1 : itemsBag2;
                if (bag == null || index < 0 || index >= bag.size()) {
                    return;
                }
                Item item = bag.get(index);
                if (item == null || !item.isNotNullItem()) {
                    return;
                }
                if (item.template.id == ConstItem.RUONG_GO) {
                    Service.gI().sendThongBao(pl, "Không thể giao dịch Rương Gỗ");
                    return;
                }
                if (quantity > item.quantity || quantity <= 0) {
                    return;
                }
                if (isItemCannotTran(item)) {
                    removeItemTrade(pl, index);
                } else {
                    if (quantity > ConstTrade.MAX_STACK_PER_SLOT) {
                        int n = quantity / ConstTrade.MAX_STACK_PER_SLOT;
                        int left = quantity % ConstTrade.MAX_STACK_PER_SLOT;
                        for (int i = 0; i < n; i++) {
                            Item itemTrade = ItemService.gI().copyItem(item);
                            itemTrade.quantity = ConstTrade.MAX_STACK_PER_SLOT;
                            itemTrade.quantityGD = itemTrade.quantity;
                            if (pl.equals(this.player1)) {
                                InventoryService.gI().subQuantityItem(itemsBag1, item, itemTrade.quantity);
                                itemsTrade1.add(itemTrade);
                            } else {
                                InventoryService.gI().subQuantityItem(itemsBag2, item, itemTrade.quantity);
                                itemsTrade2.add(itemTrade);
                            }
                        }
                        if (left > 0) {
                            Item itemTrade = ItemService.gI().copyItem(item);
                            itemTrade.quantity = left;
                            itemTrade.quantityGD = itemTrade.quantity;
                            if (pl.equals(this.player1)) {
                                InventoryService.gI().subQuantityItem(itemsBag1, item, itemTrade.quantity);
                                itemsTrade1.add(itemTrade);
                            } else {
                                InventoryService.gI().subQuantityItem(itemsBag2, item, itemTrade.quantity);
                                itemsTrade2.add(itemTrade);
                            }
                        }
                    } else {
                        Item itemTrade = ItemService.gI().copyItem(item);
                        itemTrade.quantity = quantity != 0 ? quantity : 1;
                        itemTrade.quantityGD = itemTrade.quantity;
                        if (pl.equals(this.player1)) {
                            InventoryService.gI().subQuantityItem(itemsBag1, item, itemTrade.quantity);
                            itemsTrade1.add(itemTrade);
                        } else {
                            InventoryService.gI().subQuantityItem(itemsBag2, item, itemTrade.quantity);
                            itemsTrade2.add(itemTrade);
                        }
                    }
                }
            }
        } else {
            Service.gI().sendThongBaoFromAdmin(pl,
                    "|5|VUI LÒNG KÍCH HOẠT TÀI KHOẢN TẠI\n|7|Liên Hệ Admin\n|5 ĐỂ MỞ GIAO DỊCH");
            removeItemTrade(pl, index);
        }
    }

    private void sendUpdateGoldTrade(Player pl) {
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(5); // Mã lệnh để cập nhật vàng giao dịch
            if (pl.equals(player1)) {
                msg.writer().writeInt(0); // Đặt vàng về 0
            } else {
                msg.writer().writeInt(0); // Đặt vàng về 0
            }
            pl.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(Trade.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }
    
    // Các phương thức khác giữ nguyên
    private void removeItemTrade(Player pl, byte index) {
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(2);
            msg.writer().write(index);
            pl.sendMessage(msg);
            Service.gI().sendThongBao(pl, "Không thể giao dịch vật phẩm này");
        } catch (Exception e) {
            Logger.logException(Trade.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    private void removeItemTrade2(Player pl, byte index) {
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(2);
            msg.writer().write(index);
            pl.sendMessage(msg);
        } catch (Exception e) {
            Logger.logException(Trade.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    private boolean isItemCannotTran(Item item) {
        for (Item.ItemOption io : item.itemOptions) {
            if (io.optionTemplate.id == 30) {
                return true;
            }
        }
        switch (item.template.id) {
            case 454:
            case 921:
                return true;
        }
        switch (item.template.type) {
            case 27: //
                if (item.template.id == 590) {
                    return true;
                } else {
                    return false;
                }
            case 5: //cải trang
            case 6: //đậu thần
            case 7: //sách skill
            case 8: //vật phẩm nhiệm vụ
            case 11: //flag bag
            case 13: //bùa
            case 22: //vệ tinh
            case 23: //ván bay
            case 24: //ván bay vip
            case 28: //cờ
            case 31: //bánh trung thu, bánh tết
            case 32: //giáp tập luyện
                return true;
            default:
                return false;
        }
    }

    public synchronized void cancelTrade() {
        if (disposed || !state.canCancel()) {
            return;
        }
        state = TradeState.CANCELLED;
        String notifiText = "Giao dịch bị hủy bỏ";
        if (player1 != null) {
            Service.gI().sendThongBao(player1, notifiText);
        }
        if (player2 != null) {
            Service.gI().sendThongBao(player2, notifiText);
        }
        closeTab();
        dispose();
    }

    private void closeTab() {
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(7);
            if (player1 != null) {
                player1.sendMessage(msg);
            }
            if (player2 != null) {
                player2.sendMessage(msg);
            }
        } catch (Exception e) {
            Logger.logException(Trade.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public synchronized void dispose() {
        if (disposed) {
            return;
        }
        disposed = true;
        if (player1 != null) {
            if (player1.idMark != null) {
                player1.idMark.setPlayerTradeId(-1);
            }
            TransactionService.PLAYER_TRADE.remove(player1);
        }
        if (player2 != null) {
            if (player2.idMark != null) {
                player2.idMark.setPlayerTradeId(-1);
            }
            TransactionService.PLAYER_TRADE.remove(player2);
        }
        this.player1 = null;
        this.player2 = null;
        this.itemsBag1 = null;
        this.itemsBag2 = null;
        this.itemsTrade1 = null;
        this.itemsTrade2 = null;
    }

    public synchronized void lockTran(Player pl) {
        if (disposed || !start || !state.canLock() || pl == null) {
            return;
        }
        if (pl.equals(player1)) {
            if (locked1) return;
            locked1 = true;
        } else {
            if (locked2) return;
            locked2 = true;
        }
        state = (locked1 && locked2) ? TradeState.LOCKED_BOTH : TradeState.LOCKED_ONE;
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(6);
            if (pl.equals(player1)) {
                msg.writer().writeInt(goldTrade1);
                msg.writer().writeByte(itemsTrade1.size());
                for (Item item : itemsTrade1) {
                    msg.writer().writeShort(item.template.id);
                    if (player1.getSession().version < 222) {
                        msg.writer().writeByte(item.quantity > Byte.MAX_VALUE ? Byte.MAX_VALUE : item.quantity);
                    } else {
                        msg.writer().writeInt(item.quantity);
                    }
                    msg.writer().writeByte(item.itemOptions.size());
                    for (Item.ItemOption io : item.itemOptions) {
                        msg.writer().writeByte(io.optionTemplate.id);
                        msg.writer().writeShort(io.param);
                    }
                }
                player2.sendMessage(msg);
            } else {
                msg.writer().writeInt(goldTrade2);
                msg.writer().writeByte(itemsTrade2.size());
                for (Item item : itemsTrade2) {
                    msg.writer().writeShort(item.template.id);
                    if (player2.getSession().version < 222) {
                        msg.writer().writeByte(item.quantity > Byte.MAX_VALUE ? Byte.MAX_VALUE : item.quantity);
                    } else {
                        msg.writer().writeInt(item.quantity);
                    }
                    msg.writer().writeByte(item.itemOptions.size());
                    for (Item.ItemOption io : item.itemOptions) {
                        msg.writer().writeByte(io.optionTemplate.id);
                        msg.writer().writeShort(io.param);
                    }
                }
                player1.sendMessage(msg);
            }
        } catch (Exception e) {
            Logger.logException(Trade.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
            if (player2.isBot) {
                if (pl.equals(player1)) {
                    ((Bot) player2).shop.CheckTraDe(itemsTrade1);
                }
            }
        }
    }

    public synchronized void acceptTrade() {
        if (disposed || !start) {
            return;
        }
        this.accept++;
        if (this.accept == 2) {
            this.startTrade();
        }
    }

    public synchronized void acceptTrade(Player pl) {
        if (disposed || !start || pl == null) {
            return;
        }
        boolean botFallback = (player2 != null && player2.isBot && state == TradeState.LOCKED_ONE);
        if (!state.canAccept() && !botFallback) {
            return;
        }
        if (pl.equals(player1)) {
            if (accepted1) return;
            accepted1 = true;
        } else if (pl.equals(player2)) {
            if (accepted2) return;
            accepted2 = true;
        } else {
            return;
        }
        this.accept++;
        if (this.accept == 1) {
            this.state = TradeState.ACCEPTED_ONE;
        } else if (this.accept == 2) {
            this.startTrade();
        }
    }

    private void startTrade() {
        if (disposed || player1 == null || player2 == null || player1.zone == null || player2.zone == null
                || player1.isDie() || player2.isDie()
                || (player1.protection != null && player1.protection.isLocked())
                || (player2.protection != null && player2.protection.isLocked())) {
            cancelTrade();
            return;
        }

        PlayerLockManager.gI().withOrderedPlayerLocks(player1.id, player2.id, () -> {
            if (disposed || player1 == null || player2 == null
                    || player1.isDie() || player2.isDie() || player1.zone == null || player2.zone == null) {
                cancelTrade();
                return;
            }

            if (player1.inventory.gold < goldTrade1 || player2.inventory.gold < goldTrade2) {
                cancelTrade();
                return;
            }

            byte tradeStatus = SUCCESS;
            if ((long) player1.inventory.gold + goldTrade2 > player1.inventory.getLimitGold()) {
                tradeStatus = FAIL_MAX_GOLD_PLAYER1;
            } else if ((long) player2.inventory.gold + goldTrade1 > player2.inventory.getLimitGold()) {
                tradeStatus = FAIL_MAX_GOLD_PLAYER2;
            }

            if (tradeStatus != SUCCESS) {
                sendNotifyTrade(tradeStatus);
                cancelTrade();
                return;
            }

            for (Item item : itemsTrade1) {
                if (!player2.isBot) {
                    if (!InventoryService.gI().addItemList(itemsBag2, item)) {
                        tradeStatus = FAIL_NOT_ENOUGH_BAG_P2;
                        break;
                    }
                }
            }

            if (tradeStatus != SUCCESS) {
                sendNotifyTrade(tradeStatus);
                cancelTrade();
                return;
            }

            for (Item item : itemsTrade2) {
                if (!player1.isBot) {
                    if (!InventoryService.gI().addItemList(itemsBag1, item)) {
                        tradeStatus = FAIL_NOT_ENOUGH_BAG_P1;
                        break;
                    }
                }
            }

            if (tradeStatus == SUCCESS) {
                state = TradeState.COMMITTING;
                player1.inventory.gold += goldTrade2;
                player2.inventory.gold += goldTrade1;
                player1.inventory.gold -= goldTrade1;
                player2.inventory.gold -= goldTrade2;
                player1.inventory.itemsBag = itemsBag1;
                player2.inventory.itemsBag = itemsBag2;

                InventoryService.gI().sendItemBags(player1);
                InventoryService.gI().sendItemBags(player2);
                PlayerService.gI().sendInfoHpMpMoney(player1);
                PlayerService.gI().sendInfoHpMpMoney(player2);

                PlayerRepository.gI().logTransaction(player1, player2, goldTrade1, goldTrade2, itemsTrade1, itemsTrade2,
                        bag1Before, bag2Before, this.player1.inventory.itemsBag, this.player2.inventory.itemsBag,
                        gold1Before, gold2Before, this.player1.inventory.gold, this.player2.inventory.gold);
                state = TradeState.COMPLETED;
                InMemoryEventBus.gI().publishAsync(new TradeCompletedEvent(
                        player1.id, player1.name,
                        player2.id, player2.name,
                        goldTrade1, goldTrade2,
                        itemsTrade1.size(), itemsTrade2.size(),
                        System.currentTimeMillis()));
                sendNotifyTrade(tradeStatus);
                closeTab();
                dispose();
            } else {
                sendNotifyTrade(tradeStatus);
                cancelTrade();
            }
        });
    }

    private static final byte SUCCESS = 0;
    private static final byte FAIL_MAX_GOLD_PLAYER1 = 1;
    private static final byte FAIL_MAX_GOLD_PLAYER2 = 2;
    private static final byte FAIL_NOT_ENOUGH_BAG_P1 = 3;
    private static final byte FAIL_NOT_ENOUGH_BAG_P2 = 4;
    private static final byte FAIL_ACTVIE = 5;

    private void sendNotifyTrade(byte status) {
        if (player1 != null && player1.idMark != null) {
            player1.idMark.setLastTimeTrade(System.currentTimeMillis());
        }
        if (player2 != null && player2.idMark != null) {
            player2.idMark.setLastTimeTrade(System.currentTimeMillis());
        }
        switch (status) {
            case SUCCESS:
                if (player1 != null) Service.gI().sendThongBao(player1, "Giao dịch thành công");
                if (player2 != null) Service.gI().sendThongBao(player2, "Giao dịch thành công");
                break;
            case FAIL_MAX_GOLD_PLAYER1:
                if (player1 != null) Service.gI().sendThongBao(player1, "Giao dịch thất bại do số lượng vàng sau giao dịch vượt tối đa");
                if (player2 != null && player1 != null) Service.gI().sendThongBao(player2, "Giao dịch thất bại do số lượng vàng " + player1.name + " sau giao dịch vượt tối đa");
                break;
            case FAIL_MAX_GOLD_PLAYER2:
                if (player2 != null) Service.gI().sendThongBao(player2, "Giao dịch thất bại do số lượng vàng sau giao dịch vượt tối đa");
                if (player1 != null && player2 != null) Service.gI().sendThongBao(player1, "Giao dịch thất bại do số lượng vàng " + player2.name + " sau giao dịch vượt tối đa");
                break;
            case FAIL_NOT_ENOUGH_BAG_P1:
                if (player1 != null) Service.gI().sendThongBao(player1, "Giao dịch thất bại vì bạn không đủ chỗ chứa");
                if (player2 != null && player1 != null) Service.gI().sendThongBao(player2, "Giao dịch thất bại vì " + player1.name + " không đủ chỗ chứa");
                break;
            case FAIL_NOT_ENOUGH_BAG_P2:
                if (player1 != null && player2 != null) Service.gI().sendThongBao(player1, "Giao dịch thất bại vì " + player2.name + " không đủ chỗ chứa");
                if (player2 != null) Service.gI().sendThongBao(player2, "Giao dịch thất bại vì bạn không đủ chỗ chứa");
                break;
            case FAIL_ACTVIE:
                if (player1 != null) Service.gI().sendThongBao(player1, "Truy Cập: " + ServerManager.DOMAIN + "\n Để Mở Thành Viên");
                if (player2 != null) Service.gI().sendThongBao(player2, "Truy Cập: " + ServerManager.DOMAIN + "\n Để Mở Thành Viên");
                break;
        }
    }

    public void addItemBot(Item it) {
        itemsTrade2.add(it);
    }

    public synchronized void update() {
        if (!disposed && this.start && Util.canDoWithTime(lastTimeStart, Manager.TRADE_TIME_MS)) {
            this.cancelTrade();
        }
    }
}
