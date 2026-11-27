package nro.services;

import nro.services.map.MapService;
import nro.protocol.presenter.ChatPresenter;
import nro.protocol.presenter.CombatPresenter;
import nro.protocol.presenter.ItemMapPresenter;
import nro.protocol.presenter.NotificationPresenter;
import nro.protocol.presenter.PlayerAppearancePresenter;
import nro.protocol.presenter.PlayerStatsPresenter;
import nro.protocol.presenter.ZonePresenter;
import nro.services.map.NpcService;
import nro.services.map.ItemMapService;
import nro.utils.Functions;
import nro.consts.ConstNpc;
import nro.consts.ConstPlayer;
import nro.utils.FileIO;
import nro.data.DataGame;
import nro.models.boss.BossData;
import nro.models.boss.nhan_ban.NhanBan;
import nro.models.boss.luyen_tap_tu_dong.TrainingBoss;
import nro.consts.ConstAchievement;
import nro.repositories.PlayerRepository;
import java.io.IOException;
import java.util.ArrayList;
import java.util.List;
import nro.models.item.Item;
import nro.models.map.ItemMap;
import nro.models.mob.Mob;
import nro.models.player.Pet;
import nro.models.item.Item.ItemOption;
import java.io.DataOutputStream;
import java.util.concurrent.TimeUnit;
import nro.models.bot.BotAttackplayer;
import nro.repositories.AccountRepository;
import nro.shared.concurrency.GameScheduler;
import nro.models.map.Zone;
import nro.models.player.Player;
import nro.network.MySession;
import nro.models.skill.Skill;
import nro.network.Message;
import nro.server.Client;
import nro.services.map.ChangeMapService;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;
import nro.models.map.MaBuHold;
import nro.systems.matches.TOP;
import nro.models.mob.bigboss.GauTuongCuop;
import nro.models.npc.NonInteractiveNPC;
import nro.models.npc.Npc;
import nro.models.npc.list.DuaHau;
import nro.models.player.system.Template;
import nro.models.player.system.Template.Part;
import nro.server.Manager;

/**
 *
 * @author By Mr Blue
 *
 */
public class Service {

    public static final int[] flagTempId = FlagService.flagTempId;
    public static final int[] flagIconId = FlagService.flagIconId;

    private Service() {
    }

    private static final class Holder {
        private static final Service INSTANCE = new Service();
    }

    public static Service gI() {
        return Holder.INSTANCE;
    }

    public void showYourNumber(Player player, String Number, String result, String finish, int type) {
        NotificationPresenter.gI().showYourNumber(player, Number, result, finish, type);
    }

    public void SendImgSkill9(short SkillId, int IdAnhSKill) {
        CombatPresenter.gI().sendImgSkill9(SkillId, IdAnhSKill);
    }

    public void sendPetFollow(Player player, short smallId) {
        EffectService.gI().sendPetFollow(player, smallId);
    }

    public void sendBadgesPlayer(Player player, int sec, int idImg) {
        EffectService.gI().sendBadgesPlayer(player, sec, idImg);
    }

    public void sendChibi(Player player) {
        EffectService.gI().sendChibi(player);
    }

    public void sendHaveChibiFollowToAllMap(Player pl) {
        EffectService.gI().sendHaveChibiFollowToAllMap(pl);
    }

    public void ClosePanel(Player pl) {
        NotificationPresenter.gI().closePanel(pl);
    }

    public void sendChibiFollowToMe(Player me, Player pl) {
        EffectService.gI().sendChibiFollowToMe(me, pl);
    }

    public void showListTop(Player player, List<TOP> tops) {
        RankService.gI().showListTop(player, tops);
    }

    public void showListTopTraiDat(Player player, List<TOP> tops) {
        RankService.gI().showListTopTraiDat(player, tops);
    }

    public void showListTopNamek(Player player, List<TOP> tops) {
        RankService.gI().showListTopNamek(player, tops);
    }

    public void showListTopXayda(Player player, List<TOP> tops) {
        RankService.gI().showListTopXayda(player, tops);
    }

    public void showTopClanBDKB(Player player) {
        RankService.gI().showTopClanBDKB(player);
    }

    public void showMyTopClanBDKB(Player player) {
        RankService.gI().showMyTopClanBDKB(player);
    }

    public void showTopClanKhiGas(Player player) {
        RankService.gI().showTopClanKhiGas(player);
    }

    public void showTopClanCDRD(Player player) {
        RankService.gI().showTopClanCDRD(player);
    }

    public void sendMessAllPlayer(Message msg) {
        PlayerService.gI().sendMessageAllPlayer(msg);
    }

    public void sendMessAllPlayerIgnoreMe(Player player, Message msg) {
        PlayerService.gI().sendMessageIgnore(player, msg);
    }

    public void sendMessAllPlayerInMap(Zone zone, Message msg) {
        if (zone == null) {
            msg.dispose();
            return;
        }
        List<Player> players = zone.getPlayers();
        if (players.isEmpty()) {
            msg.dispose();
            return;
        }
        for (int i = players.size() - 1; i >= 0; i--) {
            Player pl = players.get(i);
            if (pl != null) {
                pl.sendMessage(msg);
            }
        }
        msg.cleanup();
    }

    public void sendMessAllPlayerInMap(Player player, Message msg) {
        if (player == null || player.zone == null) {
            msg.dispose();
            return;
        }
        if (MapService.gI().isMapOffline(player.zone.map.mapId)) {
            if (player instanceof TrainingBoss || player instanceof NonInteractiveNPC) {
                List<Player> players = player.zone.getPlayers();
                if (players.isEmpty()) {
                    msg.dispose();
                    return;
                }
                for (int i = 0; i < players.size(); i++) {
                    Player pl = players.get(i);
                    if (pl != null && (player instanceof NonInteractiveNPC || ((TrainingBoss) player).playerAtt.equals(pl))) {
                        pl.sendMessage(msg);
                    }
                }
            } else {
                player.sendMessage(msg);
            }
        } else {
            List<Player> players = player.zone.getPlayers();
            if (players.isEmpty()) {
                msg.dispose();
                return;
            }
            for (int i = 0; i < players.size(); i++) {
                Player pl = players.get(i);
                if (pl != null && pl.getSession() != null && pl.isPl()) {
                    pl.sendMessage(msg);
                }
            }
        }
        msg.cleanup();
    }

    public void sendMessAnotherNotMeInMap(Player player, Message msg) {
        if (player == null || player.zone == null) {
            msg.cleanup();
            return;
        }
        if (MapService.gI().isMapOffline(player.zone.map.mapId)) {
            if (player instanceof TrainingBoss || player instanceof NonInteractiveNPC) {
                List<Player> players = player.zone.getPlayers();
                if (players.isEmpty()) {
                    msg.dispose();
                    return;
                }
                for (int i = 0; i < players.size(); i++) {
                    Player pl = players.get(i);
                    if (pl != null && !pl.equals(player) && (player instanceof NonInteractiveNPC || ((TrainingBoss) player).playerAtt.equals(pl))) {
                        pl.sendMessage(msg);
                    }
                }
            }
        } else {
            List<Player> players = player.zone.getPlayers();
            if (players.isEmpty()) {
                msg.dispose();
                return;
            }
            for (int i = 0; i < players.size(); i++) {
                Player pl = players.get(i);
                if (pl != null && pl.getSession() != null && !pl.equals(player) && pl.isPl()) {
                    pl.sendMessage(msg);
                }
            }
        }
        msg.cleanup();
    }

    public void Send_Info_NV(Player pl) {
        CombatPresenter.gI().sendInfoNV(pl);
    }

    public void Send_Info_NV_do_Injure(Player pl) {
        CombatPresenter.gI().sendInfoNVDoInjure(pl);
    }

    public void sendInfoPlayerEatPea(Player pl) {
        CombatPresenter.gI().sendInfoPlayerEatPea(pl);
    }

    public void reload_HP_NV(Player pl) {
        CombatPresenter.gI().reloadHpNV(pl);
    }

    public void resetPoint(Player player, int x, int y) {
        CombatPresenter.gI().resetPoint(player, x, y);
    }

    public void clearMap(Player player) {
        ZonePresenter.clearMap(player);
    }

    public boolean isMessageContainsThang(String text) {
        return ChatPresenter.gI().isMessageContainsThang(text);
    }

    public void chat(Player player, String text) {
        ChatPresenter.gI().chat(player, text);
    }

    public void chatJustForMe(Player me, Player plChat, String text) {
        ChatPresenter.gI().chatJustForMe(me, plChat, text);
    }

    public Npc getNpc(Player player) {
        Npc closestNpc = null;
        double closestDistance = Double.MAX_VALUE;
        for (Npc npc : player.zone.map.npcs) {
            double distance = Util.getDistance(player, npc);
            if (distance <= 150 && distance < closestDistance) {
                closestDistance = distance;
                closestNpc = npc;
            }
        }
        return closestNpc;
    }

    public void Transport(Player pl) {
        ZonePresenter.transport(pl);
    }

    public void Transport(Player pl, int type) {
        ZonePresenter.transport(pl, type);
    }

    public void point(Player player) {
        PlayerStatsPresenter.gI().point(player);
    }

    public String name(Player player) {
        if (player.isPl() && player.clan != null) {
            try {
                if (!player.clan.name2.isEmpty()) {
                    return "[" + player.clan.name2 + "] " + player.name;
                } else if (player.clan.name.length() > 3) {
                    return "[" + player.clan.name.substring(0, 3) + "] " + player.name;
                } else {
                    return "[" + player.clan.name + "] " + player.name;
                }
            } catch (Exception e) {
                Logger.logException(Service.class, e);
            }
        } else if (player.name == null) {
            return "";
        }
        return player.name;
    }

    public void player(Player pl) {
        if (pl == null) {
            return;
        }
        Message msg;
        try {
            msg = messageSubCommand((byte) 0);
            msg.writer().writeInt((int) pl.id);
            msg.writer().writeByte(pl.playerTask.taskMain.id);
            msg.writer().writeByte(pl.gender);
            msg.writer().writeShort(pl.head);
            msg.writer().writeUTF(pl.name);
            msg.writer().writeByte(0); //cPK
            msg.writer().writeByte(pl.typePk);
            msg.writer().writeLong(pl.nPoint.power);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(pl.gender);
            ArrayList<Skill> skills = (ArrayList<Skill>) pl.playerSkill.skills;
            msg.writer().writeByte(pl.playerSkill.getSizeSkill());
            for (Skill skill : skills) {
                if (skill.skillId != -1) {
                    msg.writer().writeShort(skill.skillId);
                }
            }
            if (pl.getSession().version >= 214) {
                msg.writer().writeLong(pl.inventory.gold);
            } else {
                msg.writer().writeInt((int) pl.inventory.gold);
            }
            msg.writer().writeInt(pl.inventory.ruby);
            msg.writer().writeInt(pl.inventory.gem);
            ArrayList<Item> itemsBody = (ArrayList<Item>) pl.inventory.itemsBody;
            msg.writer().writeByte(itemsBody.size());
            for (Item item : itemsBody) {
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());
                    List<ItemOption> itemOptions = item.itemOptions;
                    msg.writer().writeByte(itemOptions.size());
                    for (ItemOption itemOption : itemOptions) {
                        msg.writer().writeByte(itemOption.optionTemplate.id);
                        msg.writer().writeShort(itemOption.param);
                    }
                }

            }
            ArrayList<Item> itemsBag = (ArrayList<Item>) pl.inventory.itemsBag;
            msg.writer().writeByte(itemsBag.size());
            for (int i = 0; i < itemsBag.size(); i++) {
                Item item = itemsBag.get(i);
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());
                    List<ItemOption> itemOptions = item.itemOptions;
                    msg.writer().writeByte(itemOptions.size());
                    for (ItemOption itemOption : itemOptions) {
                        msg.writer().writeByte(itemOption.optionTemplate.id);
                        msg.writer().writeShort(itemOption.param);
                    }
                }

            }
            ArrayList<Item> itemsBox = (ArrayList<Item>) pl.inventory.itemsBox;
            msg.writer().writeByte(itemsBox.size());
            for (int i = 0; i < itemsBox.size(); i++) {
                Item item = itemsBox.get(i);
                if (!item.isNotNullItem()) {
                    msg.writer().writeShort(-1);
                } else {
                    msg.writer().writeShort(item.template.id);
                    msg.writer().writeInt(item.quantity);
                    msg.writer().writeUTF(item.getInfo());
                    msg.writer().writeUTF(item.getContent());
                    List<ItemOption> itemOptions = item.itemOptions;
                    msg.writer().writeByte(itemOptions.size());
                    for (ItemOption itemOption : itemOptions) {
                        msg.writer().writeByte(itemOption.optionTemplate.id);
                        msg.writer().writeShort(itemOption.param);
                    }
                }
            }
            DataGame.sendHeadAvatar(msg);
            msg.writer().writeShort(514);
            msg.writer().writeShort(515);
            msg.writer().writeShort(537);
            msg.writer().writeByte(pl.fusion.typeFusion != ConstPlayer.NON_FUSION ? 1 : 0);
            msg.writer().writeInt(pl.deltaTime);
            msg.writer().writeByte(pl.isNewMember ? 1 : 0);
            msg.writer().writeShort(pl.getAura());
            msg.writer().writeByte(pl.getEffFront());
            msg.writer().writeShort(pl.getHat());
            pl.sendMessage(msg);
            msg.cleanup();
        } catch (Exception e) {
            Logger.logException(Service.class, e);
        }
    }

    public Message messageNotLogin(byte command) throws IOException {
        return NotificationPresenter.gI().messageNotLogin(command);
    }

    public Message messageNotMap(byte command) throws IOException {
        return NotificationPresenter.gI().messageNotMap(command);
    }

    public Message messageSubCommand(byte command) throws IOException {
        return NotificationPresenter.gI().messageSubCommand(command);
    }

    public void addSMTN(Player player, byte type, long param, boolean isOri) {
        if (player.nPoint == null) {
            return;
        }

        if (player.isPet) {
            player.nPoint.powerUp(param);
            player.nPoint.tiemNangUp(param);

            Player master = ((Pet) player).master;

            long masterParam = (long) (param * 0.5);
            masterParam = master.nPoint.calSubTNSM(masterParam);

            long maxPower = master.nPoint.getPowerLimit();
            if (master.nPoint.power >= maxPower) {
                return;
            }
            if (master.nPoint.power + masterParam > maxPower) {
                masterParam = maxPower - master.nPoint.power;
            }

            master.nPoint.powerUp(masterParam);
            master.nPoint.tiemNangUp(masterParam);

            addSMTN(master, type, masterParam, true);

        } else if (player.isBot) {
            player.nPoint.power += param;
            player.nPoint.tiemNang += param;

        } else {
            long maxPower = player.nPoint.getPowerLimit();

            if (player.nPoint.power >= maxPower) {
                return;
            }
            if (player.nPoint.power + param > maxPower) {
                param = maxPower - player.nPoint.power;
                if (param <= 0) {
                    return;
                }
            }

            switch (type) {
                case 1:
                    player.nPoint.tiemNangUp(param);
                    break;
                case 2:
                    player.nPoint.powerUp(param);
                    player.nPoint.tiemNangUp(param);
                    break;
                default:
                    player.nPoint.powerUp(param);
                    break;
            }

            PlayerService.gI().sendTNSM(player, type, param);

            if (isOri && player.clan != null) {
                player.clan.addSMTNClan(player, param);
            }
        }
    }

    public String get_HanhTinh(int hanhtinh) {
        String name = Manager.NCLASS_NAMES.get((byte) hanhtinh);
        if (name != null) {
            return name;
        }
        switch (hanhtinh) {
            case 0:
                return "Trái Đất";
            case 1:
                return "Namếc";
            case 2:
                return "Xayda";
            default:
                return "";
        }
    }

    public List<String> ListCaption(int gender) {
        List<String> captions = new ArrayList<>();
        for (Template.CaptionTemplate ct : Manager.CAPTIONS) {
            captions.add(ct.getCaption(gender));
        }
        if (captions.isEmpty()) {
            captions.add("Tân thủ");
        }
        return captions;
    }

    public String getCurrStrLevel(Player pl) {
        if (pl == null || pl.nPoint == null) {
            return "";
        }
        Template.CaptionTemplate ct = Manager.getCaptionForPower(pl.nPoint.power);
        if (ct != null) {
            return ct.getCaption(pl.gender);
        }
        return "";
    }

    public int getCurrLevel(Player pl) {
        if (pl == null || pl.nPoint == null) {
            return 0;
        }
        long sucmanh = pl.nPoint.power;
        for (int i = Manager.CAPTIONS.size() - 1; i >= 0; i--) {
            if (sucmanh >= Manager.CAPTIONS.get(i).power) {
                return i;
            }
        }
        return 0;
    }

    public void hsChar(Player pl, int hp, int mp) {
        if (pl != null && pl.isPl() && pl.effectSkill != null && pl.effectSkill.isBodyChangeTechnique) {
            PlayerService.gI().changeAndSendTypePK(pl, 5);
        }
        ZonePresenter.hsChar(pl, hp, mp);
    }

    public void charDie(Player pl) {
        ZonePresenter.charDie(pl);
    }

    public void attackMob(Player pl, int mobId, boolean isMobMe, int masterId) {
        if (pl != null && pl.zone != null) {
            if (!isMobMe) {
                for (Mob mob : pl.zone.mobs) {
                    if (mob.id == mobId) {
                        SkillService.gI().useSkill(pl, null, mob, -1, null);
                        break;
                    }
                }
            } else {
                Player plAtt = pl.zone.getPlayerInMap(masterId);
                if (plAtt != null && SkillService.gI().canAttackPlayer(pl, plAtt)) {
                    Mob mob = plAtt.mobMe;
                    if (mob != null) {
                        mob.injured(pl, pl.nPoint.getDameAttack(false), true);
                    }
                }
            }
        }
    }

    public void Send_Caitrang(Player player) {
        PlayerAppearancePresenter.gI().sendCaitrang(player);
    }

    public void setNotMonkey(Player player) {
        PlayerAppearancePresenter.gI().setNotMonkey(player);
    }

    public void sendFlagBag(Player pl) {
        PlayerAppearancePresenter.gI().sendFlagBag(pl);
    }

    public void sendThongBaoOK(Player pl, String text) {
        NotificationPresenter.gI().sendThongBaoOK(pl, text);
    }

    public void sendThongBaoOK(MySession session, String text) {
        NotificationPresenter.gI().sendThongBaoOK(session, text);
    }

    public void sendThongBaoAllPlayer(String thongBao) {
        NotificationPresenter.gI().sendThongBaoAllPlayer(thongBao);
    }

    public void sendBigMessage(Player player, int iconId, String text) {
        NotificationPresenter.gI().sendBigMessage(player, iconId, text);
    }

    public void sendThongBaoFromAdmin(Player player, String text) {
        NotificationPresenter.gI().sendThongBaoFromAdmin(player, text);
    }

    public void sendThongBao(Player pl, String thongBao) {
        NotificationPresenter.gI().sendThongBao(pl, thongBao);
    }

    public void sendThongBao(List<Player> pl, String thongBao) {
        NotificationPresenter.gI().sendThongBao(pl, thongBao);
    }

    public void sendThongBaoToAnotherNotMe(Player me, String text) {
        NotificationPresenter.gI().sendThongBaoToAnotherNotMe(me, text);
    }

    public void sendMoney(Player pl) {
        PlayerStatsPresenter.gI().sendMoney(pl);
    }

    public void sendToAntherMePickItem(Player player, int itemMapId) {
        ItemMapPresenter.gI().sendToAntherMePickItem(player, itemMapId);
    }

    public void openFlagUI(Player pl) {
        FlagService.gI().openFlagUI(pl);
    }

    public void changeFlag(Player pl, int index) {
        FlagService.gI().changeFlag(pl, index);
    }

    public void sendFlagPlayerToMe(Player me, Player pl) {
        FlagService.gI().sendFlagPlayerToMe(me, pl);
    }

    public void chooseFlag(Player pl, int index) {
        FlagService.gI().chooseFlag(pl, index);
    }

    public void attackPlayer(Player pl, int idPlAnPem) {
        Player player;
        if (MapService.gI().isMapOffline(pl.zone.map.mapId)) {
            player = pl.zone.getPlayerInMapOffline(pl, idPlAnPem);
        } else {
            player = pl.zone.getPlayerInMap(idPlAnPem);
        }
        SkillService.gI().useSkill(pl, player, null, -1, null);
    }

    public void releaseCooldownSkill(Player pl) {
        CombatPresenter.gI().releaseCooldownSkill(pl);
    }

    public void sendTimeSkill(Player pl) {
        CombatPresenter.gI().sendTimeSkill(pl);
    }

    public void sendTimeSkill(Player pl, Skill skill) {
        CombatPresenter.gI().sendTimeSkill(pl, skill);
    }

    public void releaseCooldownSkill(Player pl, Skill skill) {
        CombatPresenter.gI().releaseCooldownSkill(pl, skill);
    }

    public void dropItemMap(Zone zone, ItemMap item) {
        ItemMapPresenter.gI().dropItemMap(zone, item);
    }

    public void dropItemMapForMe(Player player, ItemMap item) {
        ItemMapPresenter.gI().dropItemMapForMe(player, item);
    }

    public void showInfoPet(Player pl) {
        PlayerAppearancePresenter.gI().showInfoPet(pl);
    }

    public void sendSpeedPlayer(Player pl, int speed) {
        PlayerStatsPresenter.gI().sendSpeedPlayer(pl, speed);
    }

    public void setPos(Player player, int x, int y) {
        ZonePresenter.setPos(player, x, y);
    }

    public void setPos2(Player player, int x, int y) {
        ZonePresenter.setPos2(player, x, y);
    }

    public void setPos0(Player player, int x, int y) {
        ZonePresenter.setPos0(player, x, y);
    }

    public void getPlayerMenu(Player player, int playerId) {
        ZonePresenter.getPlayerMenu(player, playerId);
    }

    public void hideWaitDialog(Player pl) {
        NotificationPresenter.gI().hideWaitDialog(pl);
    }

    public void chatPrivate(Player plChat, Player plReceive, String text) {
        ChatService.gI().chatPrivate(plChat, plReceive, text);
    }

    public void changePassword(Player player, String oldPass, String newPass, String rePass) {
        if (player.getSession().pp.equals(oldPass)) {
            if (newPass.length() >= 6) {
                if (newPass.equals(rePass)) {
                    player.getSession().pp = newPass;
                    boolean success = AccountRepository.gI().updatePassword(player.getSession().userId, player.getSession().uu, rePass);
                    if (success) {
                        Service.gI().sendThongBao(player, "Đổi mật khẩu thành công!");
                    } else {
                        Service.gI().sendThongBao(player, "Đổi mật khẩu thất bại!");
                    }
                } else {
                    Service.gI().sendThongBao(player, "Mật khẩu nhập lại không đúng!");
                }
            } else {
                Service.gI().sendThongBao(player, "Mật khẩu ít nhất 6 ký tự!");
            }
        } else {
            Service.gI().sendThongBao(player, "Mật khẩu cũ không đúng!");
        }
    }

    public void switchToCreateChar(MySession session) {
        ZonePresenter.switchToCreateChar(session);
    }

    public void sendCaption(MySession session, byte gender) {
        PlayerAppearancePresenter.gI().sendCaption(session, gender);
    }

    public void sendHavePet(Player player) {
        PlayerAppearancePresenter.gI().sendHavePet(player);
    }

    public void sendWaitToLogin(MySession session, int secondsWait) {
        NotificationPresenter.gI().sendWaitToLogin(session, secondsWait);
    }

    public void sendMessage(MySession session, int cmd, String path) {
        ZonePresenter.sendMessage(session, cmd, path);
    }

    public void sendNangDong(Player player) {
        PlayerAppearancePresenter.gI().sendNangDong(player);
    }

    public void setClientType(MySession session, Message msg) {
        try {
            session.typeClient = (msg.reader().readByte());//client_type
            session.zoomLevel = msg.reader().readByte();//zoom_level
            msg.reader().readBoolean();//is_gprs
            msg.reader().readInt();//width
            msg.reader().readInt();//height
            msg.reader().readBoolean();//is_qwerty
            msg.reader().readBoolean();//is_touch
            String platform = msg.reader().readUTF();
            String[] arrPlatform = platform.split("\\|");
            session.version = Integer.parseInt(arrPlatform[1].replaceAll("\\.", ""));
        } catch (Exception e) {
            Logger.logException(Service.class, e);
        } finally {
            msg.cleanup();
        }
        DataGame.sendLinkIP(session);
    }

    public void dropSatellite(Player pl, Item item, Zone map, int x, int y) {
        ItemMapPresenter.gI().dropSatellite(pl, item, map, x, y);
    }

    public void mabaove(Player player, int mbv) {
        int curPin = player.protection != null ? player.protection.pin : 0;
        boolean isProtected = player.protection != null && player.protection.active;
        if (Integer.toString(mbv).length() != 6) {
            Service.gI().sendThongBaoOK(player, "Mã bảo vệ phải có độ dài là 6 số.");
        } else if (curPin == 0) {
            player.idMark.setMbv(mbv);
            NpcService.gI().createMenuConMeo(player, ConstNpc.MA_BAO_VE, -1, "Bạn chưa từng kích hoạt chức năng mã bảo vệ để kích hoạt bạn cần có 30K vàng, mật khẩu của bạn là: " + mbv, "Đồng ý", "Từ chối");
        } else if (curPin != mbv) {
            Service.gI().sendThongBao(player, "Mật khẩu không đúng. Vui lòng kiểm tra lại");
        } else {
            if (isProtected) {
                NpcService.gI().createMenuConMeo(player, ConstNpc.MA_BAO_VE, -1, "Tài khoản đang được bảo vệ\nBạn có muốn tắt bảo vệ không?", "Đồng ý", "Từ chối");
            } else {
                NpcService.gI().createMenuConMeo(player, ConstNpc.MA_BAO_VE, -1, "Tài khoản không được bảo vệ\nBạn muốn bật chứ năng bảo vệ tài khoản?", "Đồng ý", "Từ chối");
            }
        }
    }

    public void sendEffPlayer(Player pl, Player plReceive, int idEff, int layer, int loop, int loopCount) {
        EffectService.gI().sendEffPlayer(pl, plReceive, idEff, layer, loop, loopCount);
    }

    public Message showInputText(String title, int maxLength) throws IOException {
        return NotificationPresenter.gI().showInputText(title, maxLength);
    }

    public void sendEffAllPlayer(Player pl, int idEff, int layer, int loop, int loopCount) {
        EffectService.gI().sendEffAllPlayer(pl, idEff, layer, loop, loopCount);
    }

    public void sendEffCaiTrang(Player pl, int costumeId) {
        EffectService.gI().sendEffCaiTrang(pl, costumeId);
    }

    public void removeEffAllPlayer(Player pl) {
        EffectService.gI().removeEffAllPlayer(pl);
    }

    public void removeEffPlayer(Player pl, int idEff) {
        EffectService.gI().removeEffPlayer(pl, idEff);
    }

    public void sendEffPlayer(Player pl) {
        EffectService.gI().sendEffPlayer(pl);
    }

    public void sendEffAllPlayerMapToMe(Player pl) {
        try {
            for (Player plM : pl.zone.getPlayers()) {
                if (plM.isPl() && plM.inventory.itemsBody.size() >= 10) {
                }
            }
        } catch (Exception e) {
            Logger.logException(Service.class, e);
        }
    }

    public void Send_Body_Mob(Mob mob, int type, int idIcon) {
        PlayerAppearancePresenter.gI().sendBodyMob(mob, type, idIcon);
    }

    public void sendPlayerVS(Player pVS1, Player pVS2, byte type) {
        CombatPresenter.gI().sendPlayerVS(pVS1, pVS2, type);
    }

    public void sendPVB(Player pVS1, Player pVS2, byte type) {
        CombatPresenter.gI().sendPVB(pVS1, pVS2, type);
    }

    public void sendPVP(Player p1, Player p2) {
        CombatPresenter.gI().sendPVP(p1, p2);
    }

    public void exitMap(Player player, long playerExitMapId) {
        ZonePresenter.exitMap(player, playerExitMapId);
    }

    public void SendPowerInfo(Player player) {
        CombatPresenter.gI().sendPowerInfo(player);
    }

    public void SendPercentPowerInfo(Player player) {
        CombatPresenter.gI().sendPercentPowerInfo(player);
    }

    public void SendMabu(Zone zone, int percent) {
        CombatPresenter.gI().sendMabu(zone, percent);
    }

    public void callNhanBan(Player player) {
        List<Skill> skillList = new ArrayList<>();
        for (byte i = 0; i < player.playerSkill.skills.size(); i++) {
            Skill skill = player.playerSkill.skills.get(i);
            if (skill.point > 0 && skill.template.id != Skill.TU_SAT && skill.template.id != Skill.TROI) {
                skillList.add(skill);
            }
        }
        int[][] skillTemp = new int[skillList.size()][3];
        for (byte i = 0; i < skillList.size(); i++) {
            Skill skill = skillList.get(i);
            if (skill.point > 0 && skill.template.id != Skill.TU_SAT && skill.template.id != Skill.TROI) {
                skillTemp[i][0] = skill.template.id;
                skillTemp[i][1] = skill.point;
                skillTemp[i][2] = skill.coolDown;
            }
        }
        BossData bossDataClone = new BossData(
                player.name,
                player.gender,
                new short[]{player.getHead(), player.getBody(), player.getLeg(), player.getFlagBag(), player.getAura(), player.getEffFront()},
                Functions.maxint(player.nPoint.dame * 10L),
                new int[]{Functions.maxint(player.nPoint.hpMax * 10L)},
                new int[]{140},
                skillTemp,
                new String[]{"|-2|Boss nhân bản đã xuất hiện rồi"}, //text chat 1
                new String[]{"|-1|Ta sẽ thay thế ngươi, haha"}, //text chat 2
                new String[]{"|-1|Lần khác ta sẽ xử đẹp ngươi"}, //text chat 3
                60
        );

        try {
            new NhanBan(player, bossDataClone);
            EffectSkillService.gI().setPKCommeson(player, 300000);
            player.lastPkCommesonTime = System.currentTimeMillis();
        } catch (Exception e) {
            Logger.logException(Service.class, e);
        }
    }

    public void sendBigBoss(Zone zone, int action, int size, int id, int dame) {
        CombatPresenter.gI().sendBigBoss(zone, action, size, id, dame);
    }

    public void sendBigBoss2(Zone zone, int action, Mob bigboss) {
        CombatPresenter.gI().sendBigBoss2(zone, action, bigboss);
    }

    public void sendBigBoss2(Player player, int action, Mob bigboss) {
        CombatPresenter.gI().sendBigBoss2(player, action, bigboss);
    }

    public void sendMabuHold(Player player, int action, short x, short y) {
        CombatPresenter.gI().sendMabuHold(player, action, x, y);
    }

    public void sendMabuHoldToMe(Player player, Player plReceive, int action, short x, short y) {
        CombatPresenter.gI().sendMabuHoldToMe(player, plReceive, action, x, y);
    }

    public void sendEffMabuHoldAllPlayerMapToMe(Player pl) {
        if (pl == null || pl.zone == null) {
            return;
        }
        for (Player plM : pl.zone.getPlayers()) {
            if (plM.isPl()) {
                if (plM.maBuHold != null) {
                    sendMabuHoldToMe(plM, pl, 1, (short) plM.maBuHold.x, (short) plM.maBuHold.y);
                }
            }
        }
    }

    public void sendEffMabuEat(Player player, Player plTarget) {
        CombatPresenter.gI().sendEffMabuEat(player, plTarget);
    }

    public void sendMabuEat(Player player, Player plTarget) {
        if (plTarget.isPl() && plTarget.maBuHold == null) {
            MaBuHold mabuHold = player.zone.getMaBuHold();
            if (mabuHold != null) {
                Thread.ofVirtual().name("sendMabuEat").start(() -> {
                    int zoneId = player.zone.zoneId;
                    player.zone.setMaBuHold(mabuHold.slot, zoneId, plTarget);
                    sendEffMabuEat(player, plTarget);
                    Functions.sleep(1000);
                    if (player.zone == null || player.zone.map.mapId != 127) {
                        return;
                    }
                    nro.models.map.Map map128 = MapService.gI().getMapById(128);
                    Zone zone = null;
                    if (map128 != null && !map128.zones.isEmpty()) {
                        if (zoneId >= 0 && zoneId < map128.zones.size()) {
                            zone = map128.zones.get(zoneId);
                        } else {
                            zone = map128.zones.get(0);
                        }
                    }
                    if (zone == null) {
                        return;
                    }
                    ChangeMapService.gI().changeMap(plTarget, zone, -1, 336);
                    Functions.sleep(500);
                    plTarget.isMabuHold = false;
                    if (plTarget.effectSkill != null && !plTarget.effectSkill.isShielding) {
                        EffectSkillService.gI().setMabuHold(plTarget, mabuHold);
                        Functions.sleep(1500);
                        if (plTarget.fusion != null && plTarget.pet != null && plTarget.fusion.typeFusion != ConstPlayer.NON_FUSION) {
                            plTarget.pet.unFusion();
                        }
                    }

                    // Spawn SuperBu trong bụng nếu khu vực đó chưa có hoặc đã chết
                    try {
                        nro.models.boss.Boss superBu = nro.models.boss.Boss_Manager.FinalBossManager.gI().getBossById(nro.models.boss.BossID.SUPERBU, 128, zone.zoneId);
                        if (superBu == null || superBu.isDie()) {
                            if (superBu != null) {
                                nro.models.boss.Boss_Manager.FinalBossManager.gI().removeBoss(superBu);
                            }
                            nro.models.boss.Boss boss = nro.models.boss.Boss_Manager.BossManager.gI().createBoss(nro.models.boss.BossID.SUPERBU);
                            if (boss != null) {
                                boss.zoneFinal = zone;
                                boss.joinMap();
                            }
                        }
                    } catch (Exception e) {
                        Logger.logException(Service.class, e);
                    }
                });
            }
        }
    }

    public void sendMabuAttackSkill(Player player) {
        CombatPresenter.gI().sendMabuAttackSkill(player);
    }

    //========================READ OPT========================
    public Message messageReadOpt(byte command) throws IOException {
        return NotificationPresenter.gI().messageReadOpt(command);
    }

    public void sendMessageServer(String data) {
        Message msg;
        try {
            msg = messageReadOpt((byte) 4);
            msg.writer().writeUTF(data);
            sendMessAllPlayer(msg);
        } catch (Exception e) {
            Logger.logException(Service.class, e);
        }
    }

    public void sendHideNpc(Player player, int npcId, boolean isHide) {
        NotificationPresenter.gI().sendHideNpc(player, npcId, isHide);
    }

    public void sendTopRank(Player pl) {
        PlayerAppearancePresenter.gI().sendTopRank(pl);
    }

    public void moveFast(Player pl, int x, int y) {
        ZonePresenter.moveFast(pl, x, y);
    }

    public void dropAndPickItemDNC(Player pl, int itemId) {
        ItemMap item = new ItemMap(pl.zone, itemId, 1, pl.location.x, pl.location.y, pl.id);
        item.options.add(new ItemOption(71 - (itemId - 220), 0));
        Service.gI().dropItemMap(pl.zone, item);
        ItemMapService.gI().pickItem(pl, item.itemMapId, true);
    }

    public void dropAndPickItem(Player pl, int itemId, int quantity) {
        ItemMap item = new ItemMap(pl.zone, itemId, quantity, pl.location.x, pl.location.y, pl.id);
        Service.gI().dropItemMap(pl.zone, item);
        ItemMapService.gI().pickItem(pl, item.itemMapId, true);
    }

    public void sendTypePK(Player player, Player boss) {
        CombatPresenter.gI().sendTypePK(player, boss);
    }

    // Get Top
    public void playerInfoUpdate(Player pl, Player plR, String plName, int plHead, int plBody, int plLeg) {
        if (pl == null) {
            return;
        }
        Message msg = null;
        try {
            msg = messageSubCommand((byte) 7);
            msg.writer().writeInt((int) pl.id);
            if (pl.clan != null) {
                msg.writer().writeInt(pl.clan.id);
            } else if (pl.isCopy) {
                msg.writer().writeInt(-2);
            } else {
                msg.writer().writeInt(-1);
            }
            msg.writer().writeByte(Service.gI().getCurrLevel(pl));
            msg.writer().writeBoolean(false);
            msg.writer().writeByte(pl.typePk);
            msg.writer().writeByte(pl.gender);
            msg.writer().writeByte(pl.gender);
            msg.writer().writeShort(plHead);
            msg.writer().writeUTF(plName);
            msg.writer().writeInt(pl.nPoint.hp);
            msg.writer().writeInt(pl.nPoint.hpMax);
            msg.writer().writeShort(plBody);
            msg.writer().writeShort(plLeg);
            int flagbag = pl.getFlagBag();
            if (pl.isPl() && plR.getSession().version >= 220) {
                switch (flagbag) {
                    case 83 ->
                        flagbag = 205;
                }
            }
            msg.writer().writeByte(flagbag); //bag
            msg.writer().writeByte(-1);
            msg.writer().writeShort(pl.location.x);
            msg.writer().writeShort(pl.location.y);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(0);
            msg.writer().writeShort(pl.getAura()); //idauraeff
            msg.writer().writeByte(pl.getEffFront()); //seteff
            msg.writer().writeShort(pl.getHat()); //id hat
            plR.sendMessage(msg);
        } catch (IOException e) {
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }

    }

    public void sendLoginFail(MySession session, boolean isLoggingIn) {
        NotificationPresenter.gI().sendLoginFail(session, isLoggingIn);
    }

    public void stealMoney(Player pl, int stealMoney) {
        CombatPresenter.gI().stealMoney(pl, stealMoney);
    }

    public void LogicEffect(Player pl, int id, int layer, int loop, int loopcount, int stand, int times) {
        CombatPresenter.gI().logicEffect(pl, id, layer, loop, loopcount, stand, times);
    }

    public void sendServerMessage(Player player, String text) {
        NotificationPresenter.gI().sendThongBao(player, text);
    }

    public void sendServerAlert(Player player, String text) {
        NotificationPresenter.gI().sendServerAlert(player, text);
    }

    public void sendDialogMessage(Player pl, String text) {
        NotificationPresenter.gI().sendThongBaoOK(pl, text);
    }

    public void sendDialogMessage(MySession session, String text) {
        NotificationPresenter.gI().sendThongBaoOK(session, text);
    }

    public void updatePlayerTotalDamage(Player pl) {
        if (pl != null) {
            PlayerRepository.updateTotalDamageMayDam(pl.id, pl.total_damage_maydam);
        }
    }

    public void updatePlayerPointMayDam(Player pl) {
        if (pl != null) {
            PlayerRepository.updatePointMayDam(pl.id, pl.point_maydam);
        }
    }

    public void sendDanhQuaiNhanNgoc(Player player) {
        if (player.event.luotNhanNgocMienPhi == 1) {
            Service.gI().sendThongBao(player, "Hôm nay bạn sẽ nhận được từ 1 đến 2 viên ngọc khi tiêu diệt 1 con quái");
        }
    }

    public static void sendIcon(MySession session, int id) {
        DataGame.sendIcon(session, id);
    }

    public void sendInfoCharMoiToMe(Player plReceive, BotAttackplayer bot) {
        ZonePresenter.sendInfoCharMoiToMe(plReceive, bot);
    }

    public void sendAppear(BotAttackplayer bot, Player player) {
        if (bot == null || bot.zone == null || player == null || player.session == null) {
            return;
        }
        sendInfoCharMoiToMe(player, bot);
    }

    public void sendDisappear(BotAttackplayer bot, Player player) {
        ZonePresenter.sendDisappear(bot, player);
    }

    public void sendPlayerInfo(Player player) {
        if (player == null || player.session == null) {
            return;
        }

        Message msg = null;
        try {
            msg = messageSubCommand((byte) 7);
            msg.writer().writeInt((int) player.id);
            msg.writer().writeInt(player.clan != null ? player.clan.id : -1);
            msg.writer().writeByte(player.typePk);
            msg.writer().writeByte(player.gender);
            msg.writer().writeShort(player.getHead());
            msg.writer().writeUTF(player.name);
            msg.writer().writeInt(player.nPoint.hp);
            msg.writer().writeInt(player.nPoint.hpMax);
            msg.writer().writeShort(player.getBody());
            msg.writer().writeShort(player.getLeg());
            msg.writer().writeByte(player.getFlagBag());
            msg.writer().writeByte(-1);
            msg.writer().writeShort(player.location.x);
            msg.writer().writeShort(player.location.y);
            msg.writer().writeShort(0);
            msg.writer().writeShort(0);
            msg.writer().writeByte(0);
            sendMessAllPlayer(msg);
        } catch (Exception e) {
            Logger.logException(Service.class, e);
        } finally {
            if (msg != null) {
                msg.cleanup();
            }
        }
    }

    public void loadMob(Player p, GauTuongCuop gauTuong) {
        ZonePresenter.loadMob(p, gauTuong);
    }

}
