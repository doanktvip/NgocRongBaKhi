package nro.services;

import nro.repositories.AccountRepository;
import java.time.Instant;
import java.time.LocalDate;
import java.time.Month;
import java.util.Date;
import nro.models.bot.BotAttackplayer;
import nro.models.map.Map;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.network.Message;
import nro.protocol.presenter.PlayerStatsPresenter;
import nro.server.Client;
import nro.services.EffectSkillService;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.map.ChangeMapService;
import nro.services.map.MapService;
import nro.server.Client;
import nro.services.EffectSkillService;
import nro.services.Service;
import nro.services.TaskService;
import nro.services.BadgesTaskService;
import nro.utils.Logger;
import nro.utils.Util;

/**
 *
 * @author By Mr Blue
 *
 */
public class PlayerService {

    public PlayerService() {
    }

    private static final class Holder {
        private static final PlayerService INSTANCE = new PlayerService();
    }

    public static PlayerService gI() {
        return Holder.INSTANCE;
    }

    public void sendTNSM(Player player, byte type, long param) {
        PlayerStatsPresenter.gI().sendTNSM(player, type, param);
    }

    public void sendMessageAllPlayer(Message msg) {
        for (Player pl : Client.gI().getPlayers()) {
            if (pl != null) {
                pl.sendMessage(msg);
            }
        }
        msg.cleanup();
    }

    public void sendMessageIgnore(Player plIgnore, Message msg) {
        for (Player pl : Client.gI().getPlayers()) {
            if (pl != null && !pl.equals(plIgnore)) {
                pl.sendMessage(msg);
            }
        }
        msg.cleanup();
    }

    public void sendInfoHp(Player player) {
        PlayerStatsPresenter.gI().sendInfoHp(player);
    }

    public void sendInfoMp(Player player) {
        PlayerStatsPresenter.gI().sendInfoMp(player);
    }

    public void sendInfoHpMp(Player player) {
        if (player.nPoint == null) {
            return;
        }
        sendInfoHp(player);
        sendInfoMp(player);
    }

    public void hoiPhuc(Player player, long hp, long mp) {
        if (!player.isDie()) {
            player.nPoint.addHp(hp);
            player.nPoint.addMp(mp);
            Service.gI().Send_Info_NV(player);
            if (!player.isPet && !player.isNewPet) {
                PlayerService.gI().sendInfoHpMp(player);
            }
        }
    }

    public void sendInfoHpMpMoney(Player player) {
        if (player == null || !player.isPl()) {
            return;
        }
        PlayerStatsPresenter.gI().sendInfoHpMpMoney(player);
    }

    public void playerMove(Player player, int x, int y) {
        if (player.zone == null) {
            return;
        }
        if (!player.isDie()) {
            if (player.effectSkill.isCharging) {
                EffectSkillService.gI().stopCharge(player);
            }
            if (player.effectSkill.useTroi) {
                EffectSkillService.gI().removeUseTroi(player);
            }
            player.location.x = x;
            player.location.y = y;
            player.location.lastTimeplayerMove = System.currentTimeMillis();
            switch (player.zone.map.mapId) {
                case 85:
                case 86:
                case 87:
                case 88:
                case 89:
                case 90:
                case 91:
                    if (!player.isBoss && !player.isPet) {
                        if (x < 24 || x > player.zone.map.mapWidth - 24 || y < 0 || y > player.zone.map.mapHeight - 24) {
                            if (MapService.gI().getWaypointPlayerIn(player) == null) {
                                ChangeMapService.gI().changeMap(player, 21 + player.gender, 0, 200, 336);
                                return;
                            }
                        }
                        int yTop = player.zone.map.yPhysicInTop(player.location.x, player.location.y);
                        if (yTop >= player.zone.map.mapHeight - 24) {
                            ChangeMapService.gI().changeMap(player, 21 + player.gender, 0, 200, 336);
                            return;
                        }
                    }
                    break;
            }
            if (player.zone.map.mapWidth > 0 && player.zone.map.mapHeight > 0) {
                player.location.x = Math.max(0, Math.min(player.location.x, player.zone.map.mapWidth - 1));
                player.location.y = Math.max(0, Math.min(player.location.y, player.zone.map.mapHeight - 1));
            }
            if (player.pet != null) {
                player.pet.followMaster();
            }
            if (player.newPet != null) {
                player.newPet.followMaster();
            }
            if (player.isPl()) {
                int[][] tileMap = player.zone.map.tileMap;
                if (tileMap != null && tileMap.length > 0 && tileMap[0] != null) {
                    int tileY = Math.max(0, Math.min(player.location.y / 24, tileMap.length - 1));
                    int tileX = Math.max(0, Math.min(player.location.x / 24, tileMap[0].length - 1));
                    player.isFly = tileMap[tileY][tileX] == 0;
                } else {
                    player.isFly = false;
                }
                if (player.isFly && player.getMount() == -1) {
                    if (player.nPoint != null && player.nPoint.isBayPhucHoiHpKi) {
                        hoiPhuc(player, player.nPoint.hpMax / 100, player.nPoint.mpMax / 100);
                    } else if (player.nPoint != null && player.nPoint.isBayPhucHoiKI) {
                        hoiPhuc(player, 0, player.nPoint.mpMax / 100);
                    } else if (player.nPoint == null || !player.nPoint.isBayKhongTonKI) {
                        int mp = (int) (player.nPoint.mpg / (100 * (player.effectSkill.isMonkey ? 2 : 1)));
                        hoiPhuc(player, 0, -mp);
                    }
                }
            }
            MapService.gI().sendPlayerMove(player);
            TaskService.gI().checkDoneTaskGoToMap(player, player.zone);
        }
    }

    public void sendCurrentStamina(Player player) {
        PlayerStatsPresenter.gI().sendCurrentStamina(player);
    }

    public void sendMaxStamina(Player player) {
        PlayerStatsPresenter.gI().sendMaxStamina(player);
    }

    public void changeAndSendTypePK(Player player, int type) {
        changeTypePK(player, type);
        sendTypePk(player);
    }

    public void changeTypePK(Player player, int type) {
        player.typePk = (byte) type;
    }

    public void sendTypePk(Player player) {
        PlayerStatsPresenter.gI().sendTypePk(player);
    }

    public void banPlayer(Player playerBaned) {
        if (playerBaned != null && playerBaned.getSession() != null) {
            AccountRepository.gI().banAccount(playerBaned.getSession().userId, playerBaned.getSession().uu);
            Service.gI().sendThongBao(playerBaned,
                    "Tài khoản của bạn đã bị khóa\nGame sẽ mất kết nối sau 5 giây...");
            playerBaned.idMark.setLastTimeBan(System.currentTimeMillis());
            playerBaned.idMark.setBan(true);
        }
    }

    private static final int COST_GOLD_HOI_SINH = 20_000;
    private static final int COST_GEM_HOI_SINH = 1;
    private static final int COST_GOLD_HOI_SINH_NRSD = 50_000;

    public void hoiSinh(Player player) {
        if (player.isDie() && player.zone != null && player.zone.map.mapId != 51) {
            if (Util.canDoWithTime(player.lastTimeRevived, 1500)) {
                boolean canHs = false;
                if (MapService.gI().isMapBlackBallWar(player.zone.map.mapId)) {
                    if (player.inventory.gold >= COST_GOLD_HOI_SINH_NRSD) {
                        player.inventory.gold -= COST_GOLD_HOI_SINH_NRSD;
                        canHs = true;
                    } else {
                        Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện, còn thiếu "
                                + Util.numberToMoney(COST_GOLD_HOI_SINH_NRSD - player.inventory.gold) + " vàng");
                        return;
                    }
                } else {
                    if (player.inventory.gem >= COST_GEM_HOI_SINH) {
                        player.inventory.gem -= COST_GEM_HOI_SINH;
                        canHs = true;
                    } else {
                        Service.gI().sendThongBao(player, "Không đủ ngọc để thực hiện, còn thiếu "
                                + Util.numberToMoney(COST_GEM_HOI_SINH - player.inventory.gem) + " ngọc");
                        return;
                    }
                }
                if (canHs) {
                    Service.gI().sendMoney(player);
                    Service.gI().hsChar(player, player.nPoint.hpMax, player.nPoint.mpMax);
                    player.powerReduced = false;
                }
            }
        }
    }

    public void hoiSinhMaBu(Player player) {
        if (player.isDie()) {
            boolean canHs = false;
            if (MapService.gI().isMapMaBu(player.zone.map.mapId)) {
                if (player.inventory.gold >= COST_GOLD_HOI_SINH_NRSD) {
                    player.inventory.gold -= COST_GOLD_HOI_SINH_NRSD;
                    canHs = true;
                } else {
                    Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện, còn thiếu " + Util.numberToMoney(COST_GOLD_HOI_SINH_NRSD
                            - player.inventory.gold) + " vàng");
                    return;
                }
            } else {
                if (player.inventory.gold >= COST_GOLD_HOI_SINH) {
                    player.inventory.gold -= COST_GOLD_HOI_SINH;
                    canHs = true;
                } else {
                    Service.gI().sendThongBao(player, "Không đủ vàng để thực hiện, còn thiếu " + Util.numberToMoney(COST_GOLD_HOI_SINH
                            - player.inventory.gold) + " vàng");
                    return;
                }
            }
            if (canHs) {
                Service.gI().sendMoney(player);
                Service.gI().hsChar(player, player.nPoint.hpMax, player.nPoint.mpMax);
            }
        }
    }

    public void dailyLogin(Player player) {
        if (Util.compareDay(Date.from(Instant.now()), player.firstTimeLogin)) {
            player.firstTimeLogin = Date.from(Instant.now());
            BadgesTaskService.createAndResetTask(player);
            player.event.luotNhanNgocMienPhi = 1;
            player.event.luotNhanCapsuleBang = 1;
            player.lastCheckIn = null;
            LocalDate VIP_SEASON_END_DATE_FOR_CURRENT_YEAR = LocalDate.of(LocalDate.now().getYear(), Month.JULY, 5);
            LocalDate currentDate = LocalDate.now();
            if (currentDate.isAfter(VIP_SEASON_END_DATE_FOR_CURRENT_YEAR)) {
                if (player.vipState != null && player.vipState.vipPurchaseCount != 0) {
                    player.vipState.resetAll();
                }
            }
        }
    }
}
