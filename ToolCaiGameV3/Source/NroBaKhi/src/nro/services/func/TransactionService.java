package nro.services.func;
import nro.repositories.AccountRepository;
import nro.models.player.Player;
import nro.network.Message;
import nro.server.Client;
import nro.server.Maintenance;
import nro.services.Service;
import nro.utils.Functions;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;
import java.util.HashSet;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;
import nro.models.bot.Bot;
import nro.server.Manager;
import nro.server.ServerManager;
import nro.shared.concurrency.GameScheduler;

/**
 *
 * @author By Mr Blue
 * 
 */

public class TransactionService implements Runnable {

    private static final int TIME_DELAY_TRADE = 10000;

    static final Map<Player, Trade> PLAYER_TRADE = new ConcurrentHashMap<>();

    private static final byte SEND_INVITE_TRADE = 0;
    private static final byte ACCEPT_TRADE = 1;
    private static final byte ADD_ITEM_TRADE = 2;
    private static final byte CANCEL_TRADE = 3;
    private static final byte LOCK_TRADE = 5;
    private static final byte ACCEPT = 7;

    private TransactionService() {
        GameScheduler.gI().execute(this);
    }

    private static final class Holder {
        private static final TransactionService INSTANCE = new TransactionService();
    }

    public static TransactionService gI() {
        return Holder.INSTANCE;
    }

    public void controller(Player pl, Message msg) {
        try {
            byte action = msg.reader().readByte();
            int playerId = -1;
            Player plMap = null;
            Trade trade = PLAYER_TRADE.get(pl);
            if (pl.protection != null && pl.protection.isLocked()) {
                Service.gI().sendThongBao(pl, "Chức năng bảo vệ đã được bật. Bạn vui lòng kiểm tra lại");
                return;
            }
            if (action == SEND_INVITE_TRADE) {
                pl.idMark.setTransactionWP(false);
                pl.idMark.setTransactionWVP(false);
            }
            switch (action) {
                case SEND_INVITE_TRADE:
                case ACCEPT_TRADE:
                    if (!pl.getSession().actived) {
                        Service.gI().sendThongBao(pl,
                                "Truy Cập: " + ServerManager.DOMAIN + "\n Để Mở Thành Viên");
                        return;
                    }
                    playerId = msg.reader().readInt();
                    plMap = pl.zone.getPlayerInMap(playerId);
                    if (plMap != null && plMap.isPl()) {
                        if (plMap.tradeWVP) {
                            return;
                        }
                        trade = PLAYER_TRADE.get(pl);
                        if (trade == null) {
                            trade = PLAYER_TRADE.get(plMap);
                        }
                        if (trade == null) {
                            if (action == SEND_INVITE_TRADE) {
                                int tradeDelayMs = Manager.TRADE_DELAY_MS;
                                if (Util.canDoWithTime(pl.idMark.getLastTimeTrade(), tradeDelayMs)
                                        && Util.canDoWithTime(plMap.idMark.getLastTimeTrade(), tradeDelayMs)) {
                                    boolean checkLogout1 = AccountRepository.gI().checkLogout(pl);
                                    boolean checkLogout2 = AccountRepository.gI().checkLogout(plMap);
                                    if (checkLogout1) {
                                        Client.gI().kickSession(pl.getSession());
                                        break;
                                    }
                                    if (checkLogout2) {
                                        Client.gI().kickSession(plMap.getSession());
                                        break;
                                    }
                                    pl.idMark.setLastTimeTrade(System.currentTimeMillis());
                                    pl.idMark.setPlayerTradeId((int) plMap.id);
                                    sendInviteTrade(pl, plMap);
                                } else {
                                    Service.gI().sendThongBao(pl, "Thử lại sau "
                                            + TimeUtil.getTimeLeft(Math.max(pl.idMark.getLastTimeTrade(), plMap.idMark.getLastTimeTrade()), tradeDelayMs / 1000));
                                }
                            } else {
                                if (plMap.idMark.getPlayerTradeId() == pl.id) {
                                    trade = new Trade(pl, plMap);
                                    trade.openTabTrade();
                                }
                            }

                        } else {
                            Service.gI().sendThongBao(pl, "Không thể thực hiện");
                        }
                    }
                    break;
                case ADD_ITEM_TRADE:
                    if (trade != null) {
                        synchronized (trade) {
                            byte index = msg.reader().readByte();
                            int quantity = msg.reader().readInt();
                            if (quantity < 0) {
                                Service.gI().sendThongBao(pl, "Không thể thực hiện");
                                trade.cancelTrade();
                                break;
                            }
                            if (quantity == 0) {//do
                                quantity = 1;
                            }
                            if (index != -1 && quantity > Trade.QUANLITY_MAX) {
                                Service.gI().sendThongBao(pl, "Đã quá giới hạn giao dịch...");
                                trade.cancelTrade();
                                break;
                            }
                            trade.addItemTrade(pl, index, quantity);
                        }
                    }
                    break;
                case CANCEL_TRADE:
                    if (trade != null) {
                        synchronized (trade) {
                            trade.cancelTrade();
                        }
                    }
                    break;
                case LOCK_TRADE:
                    if (Maintenance.isRunning) {
                        if (trade != null) {
                            synchronized (trade) {
                                trade.cancelTrade();
                            }
                        }
                        break;
                    }
                    if (trade != null) {
                        synchronized (trade) {
                            trade.lockTran(pl);
                        }
                    }
                    break;
                case ACCEPT:
                    if (Maintenance.isRunning) {
                        if (trade != null) {
                            synchronized (trade) {
                                trade.cancelTrade();
                            }
                        }
                        break;
                    }
                    if (trade != null) {
                        synchronized (trade) {
                            trade.acceptTrade(pl);
                            if (trade.accept == 1) {
                                Service.gI().sendThongBao(pl, "Xin chờ đối phương đồng ý");
                            } else if (trade.accept == 2) {
                                trade.dispose();
                            }
                        }
                    }
                    break;
            }
        } catch (Exception e) {
            Logger.logException(this.getClass(), e);
        }
    }

    /**
     * Mời giao dịch
     */
    private void sendInviteTrade(Player plInvite, Player plReceive) {
        if(plReceive.isBot){
              ((Bot) plReceive).shop.activeTraDe(plInvite);
        }
        Message msg = null;
        try {
            msg = new Message(-86);
            msg.writer().writeByte(0);
            msg.writer().writeInt((int) plInvite.id);
            plReceive.sendMessage(msg);
        } catch (Exception e) {
        } finally {
            if (msg != null) {
                msg.cleanup();
                msg = null;
            }
        }
    }

    /**
     * Hủy giao dịch
     *
     * @param player
     */
    public void cancelTrade(Player player) {
        Trade trade = PLAYER_TRADE.get(player);
        if (trade != null) {
            trade.cancelTrade();
        }
    }

    public boolean check(Player player) {
        return PLAYER_TRADE.get(player) != null;
    }

    @Override
    public void run() {
        while (!Maintenance.isRunning) {
            long st = System.currentTimeMillis();
            try {
                Set<Trade> activeTrades = new HashSet<>(PLAYER_TRADE.values());
                for (Trade trade : activeTrades) {
                    if (trade != null) {
                        trade.update();
                    }
                }
            } catch (Exception e) {
                Logger.logException(TransactionService.class, e);
            }
            Functions.sleep(Math.max(300 - (System.currentTimeMillis() - st), 10));
        }
    }
}
