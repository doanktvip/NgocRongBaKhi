package nro.models.map.timed_map;

import java.util.ArrayList;
import java.util.List;
import nro.models.item.Item;
import nro.models.map.ItemMap;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.models.player.RewardBlackBall;
import nro.repositories.PlayerRepository;
import nro.server.Client;
import nro.services.PlayerService;
import nro.services.Service;
import nro.services.map.ChangeMapService;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;

/**
 * Service quản lý toàn diện Map và Hoạt động Sao Đen (Map 85..91)
 */
public class BlackBallWarService {

    private static final class Holder {
        private static final BlackBallWarService INSTANCE = new BlackBallWarService();
    }

    public static BlackBallWarService gI() {
        return Holder.INSTANCE;
    }

    private BlackBallWarService() {
    }

    public void dropBlackBall(Player player) {
        if (player.idMark.isHoldBlackBall()) {
            player.idMark.setHoldBlackBall(false);
            ItemMap itemMap = new ItemMap(player.zone,
                    player.idMark.getTempIdBlackBallHold(), 1, player.location.x,
                    player.zone.map.yPhysicInTop(player.location.x, player.location.y - 24),
                    -1);
            Service.gI().dropItemMap(itemMap.zone, itemMap);
            player.idMark.setTempIdBlackBallHold(-1);
            player.zone.lastTimeDropBlackBall = System.currentTimeMillis();
            Service.gI().sendFlagBag(player);

            if (player.clan != null) {
                List<Player> players = player.zone.getPlayers();
                for (Player pl : players) {
                    if (pl.clan != null && player.clan.equals(pl.clan)) {
                        Service.gI().changeFlag(pl, Util.nextInt(1, 7));
                    }
                }
            } else {
                Service.gI().changeFlag(player, Util.nextInt(1, 7));
            }
        }
    }

    public void joinMapBlackBallWar(Player player) {
        boolean changed = false;
        if (player.clan != null) {
            List<Player> players = player.zone.getPlayers();
            for (Player pl : players) {
                if (pl.clan != null && !player.equals(pl) && player.clan.equals(pl.clan) && !player.isBoss) {
                    Service.gI().changeFlag(player, pl.cFlag);
                    changed = true;
                    break;
                }
            }
        }
        if (!changed && !player.isBoss) {
            Service.gI().changeFlag(player, Util.nextInt(1, 7));
        }
    }

    public boolean pickBlackBall(Player player, Item item) {
        try {
            if (!TimeUtil.isBlackBallWarCanPick()) {
                Service.gI().sendThongBao(player, "Chưa thể nhặt lúc này, hãy đợi "
                        + TimeUtil.getSecondsUntilCanPick() + " giây nữa");
                return false;
            } else if (player.zone.finishBlackBallWar) {
                Service.gI().sendThongBao(player, "Trò chơi tìm ngọc hôm nay đã kết thúc, hẹn gặp lại vào 20h ngày mai");
                return false;
            } else {
                if (Util.canDoWithTime(player.zone.lastTimeDropBlackBall, BlackBallWarEvent.TIME_CAN_PICK_BLACK_BALL_AFTER_DROP)) {
                    player.idMark.setHoldBlackBall(true);
                    player.idMark.setTempIdBlackBallHold(item.template.id);
                    player.idMark.setLastTimeHoldBlackBall(System.currentTimeMillis());
                    Service.gI().sendFlagBag(player);
                    if (player.clan != null) {
                        List<Player> players = player.zone.getPlayers();
                        for (Player pl : players) {
                            if (pl.clan != null && player.clan.equals(pl.clan)) {
                                Service.gI().changeFlag(pl, 8);
                            }
                        }
                    } else {
                        Service.gI().changeFlag(player, 8);
                    }
                    return true;
                } else {
                    Service.gI().sendThongBao(player, "Chưa thể nhặt lúc này, hãy đợi "
                            + TimeUtil.getTimeLeft(player.zone.lastTimeDropBlackBall, BlackBallWarEvent.TIME_CAN_PICK_BLACK_BALL_AFTER_DROP / 1000) + " nữa");
                    return false;
                }
            }
        } catch (Exception ex) {
            return false;
        }
    }

    public static int getBlessCost(byte x) {
        return switch (x) {
            case BlackBallWarEvent.X3 -> BlackBallWarEvent.COST_X3;
            case BlackBallWarEvent.X5 -> BlackBallWarEvent.COST_X5;
            case BlackBallWarEvent.X7 -> BlackBallWarEvent.COST_X7;
            default -> -1;
        };
    }

    public void xHPKI(Player player, byte x) {
        int cost = getBlessCost(x);
        if (cost == -1) {
            return;
        }
        if (player.inventory.gold >= cost) {
            player.inventory.subGold(cost);
            Service.gI().sendMoney(player);
            player.effectSkin.lastTimeXHPKI = System.currentTimeMillis();
            player.effectSkin.xHPKI = x;
            player.nPoint.calPoint();
            player.nPoint.setHp((int) Math.min((long) player.nPoint.hp * x, (long) player.nPoint.hpMax));
            player.nPoint.setMp((int) Math.min((long) player.nPoint.mp * x, (long) player.nPoint.mpMax));
            PlayerService.gI().sendInfoHpMp(player);
            Service.gI().point(player);
        } else {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện, còn thiếu "
                    + Util.numberToMoney(cost - player.inventory.gold) + " vàng");
        }
    }

    public void xDame(Player player, byte x) {
        int cost = getBlessCost(x);
        if (cost == -1) {
            return;
        }
        if (player.inventory.gold >= cost) {
            player.inventory.subGold(cost);
            Service.gI().sendMoney(player);
            player.effectSkin.lastTimeXDame = System.currentTimeMillis();
            player.effectSkin.xDame = x;
            player.nPoint.calPoint();
            Service.gI().point(player);
        } else {
            Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện, còn thiếu "
                    + Util.numberToMoney(cost - player.inventory.gold) + " vàng");
        }
    }

    public void changeMap(Player player, byte index) {
        try {
            if (TimeUtil.isBlackBallWarOpen()) {
                ChangeMapService.gI().changeMap(player,
                        player.mapBlackBall.get(index).map.mapId, -1, 50, 50);
            } else {
                Service.gI().sendThongBao(player, "Trò chơi tìm ngọc hôm nay đã kết thúc, hẹn gặp lại vào 20h ngày mai");
                Service.gI().hideWaitDialog(player);
            }
        } catch (Exception ex) {
        }
    }

    /**
     * Xử lý trao giải tập trung khi một người chơi giữ ngọc sao đen thành công (300 giây).
     * - Chặn re-entrancy / vòng lặp bằng finishBlackBallWar.
     * - Reset trạng thái cầm ngọc và tháo balo ngọc ngay lập tức.
     * - Trao thưởng cho người thắng và các thành viên online khác trong bang.
     * - Trao thưởng cho thành viên offline bằng cách update trực tiếp cột data_black_ball (an toàn 100%).
     * - Trục xuất toàn bộ người chơi trong khu vực thắng bằng forceKickFromTimedMap.
     */
    public synchronized void winWar(Player player) {
        if (player == null || player.zone == null || player.zone.finishBlackBallWar) {
            return;
        }
        player.zone.finishBlackBallWar = true;

        int star = player.idMark != null ? player.idMark.getTempIdBlackBallHold() - 371 : 0;
        if (star < 1 || star > 7) {
            return;
        }

        // Reset ngay trạng thái cầm ngọc và tháo balo ngọc
        if (player.idMark != null) {
            player.idMark.setHoldBlackBall(false);
            player.idMark.setTempIdBlackBallHold(-1);
        }
        Service.gI().sendFlagBag(player);

        if (player.rewardBlackBall != null) {
            player.rewardBlackBall.reward((byte) star);
        }
        Service.gI().sendThongBao(player, "Chúc mừng bạn đã dành được Ngọc rồng " + star + " sao đen cho bang");

        if (player.clan != null) {
            List<Integer> offlineMemberIds = new ArrayList<>();
            for (var m : player.clan.members) {
                Player p = Client.gI().getPlayer(m.id);
                if (p != null) {
                    if (!p.equals(player) && p.rewardBlackBall != null) {
                        p.rewardBlackBall.reward((byte) star);
                        Service.gI().sendThongBao(p, "Bang của bạn đã đoạt được Ngọc rồng " + star + " sao đen!");
                    }
                } else {
                    offlineMemberIds.add(m.id);
                }
            }
            if (!offlineMemberIds.isEmpty()) {
                Thread.ofVirtual().name("BlackBall-OfflineReward-Clan-" + player.clan.id).start(() -> {
                    for (int memberId : offlineMemberIds) {
                        try {
                            Player onlinePlayer = Client.gI().getPlayer(memberId);
                            if (onlinePlayer != null) {
                                if (onlinePlayer.rewardBlackBall != null) {
                                    onlinePlayer.rewardBlackBall.reward((byte) star);
                                }
                                continue;
                            }
                            RewardBlackBall tempReward = new RewardBlackBall(null);
                            String rawJson = PlayerRepository.getBlackBallData(memberId);
                            tempReward.loadData(rawJson);
                            tempReward.reward((byte) star);
                            PlayerRepository.updateBlackBallReward(memberId, tempReward.toJSONString());
                        } catch (Exception e) {
                            Logger.logException(BlackBallWarService.class, e, "Lỗi trao thưởng NRĐ offline ID: " + memberId);
                        }
                    }
                });
            }
        }

        // Trục xuất toàn bộ người chơi trong khu vực thắng bằng forceKickFromTimedMap
        List<Player> players = player.zone.getPlayers();
        for (int i = players.size() - 1; i >= 0; i--) {
            if (i < players.size()) {
                Player pl = players.get(i);
                if (pl != null) {
                    TimedMapManager.gI().forceKickFromTimedMap(pl, "Trò chơi tìm ngọc tại khu vực này hôm nay đã kết thúc!");
                }
            }
        }
    }
}
