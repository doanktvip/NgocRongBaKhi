package nro.server;

import nro.services.PlayerService;
import nro.services.IntrinsicService;
import nro.repositories.SuperRankRepository;
import nro.models.boss.Boss;
import nro.models.boss.Boss_Manager.BossManager;
import nro.consts.ConstAchievement;
import nro.services.ClanService;
import nro.services.ChatGlobalService;
import nro.services.SubMenuService;
import nro.services.Service;
import nro.services.FlagBagService;
import nro.services.ItemTimeService;
import nro.services.SkillService;
import nro.services.map.NpcService;
import nro.services.TaskService;
import nro.services.map.ItemMapService;
import nro.services.FriendAndEnemyService;
import nro.consts.ConstIgnoreName;
import nro.consts.ConstMap;
import nro.utils.Util;
import nro.data.DataGame;
import nro.network.MySession;
import java.io.IOException;
import nro.services.map.ChangeMapService;
import nro.services.func.UseItem;
import nro.services.func.Input;
import nro.consts.ConstNpc;
import nro.consts.ConstTask;
import nro.data.ItemData;
import nro.repositories.PlayerRepository;
import nro.models.radar.Card;
import nro.services.RadarService;
import nro.services.map.NpcManager;
import nro.models.player.Player;
import nro.systems.matches.PVPService;
import nro.services.AchievementService;
import nro.services.ShopService;
import nro.interfaces.IMessageHandler;
import nro.network.Message;
import nro.interfaces.ISession;
import nro.models.map.timed_map.BlackBallWarService;
import nro.systems.matches.dai_hoi_vo_thuat.SuperRankService;
import nro.services.dungeon.TrainingService;
import nro.services.map.MapService;
import nro.systems.combine.CombineService;
import nro.services.func.LuckyRound;
import nro.services.func.TransactionService;
import nro.models.skill.Skill;
import nro.utils.Logger;
import nro.data.LocalResultSet;
import nro.services.ConsignShopService;
import nro.protocol.router.PacketRouter;

/**
 *
 * @author By Mr Blue
 * 
 */

public class Controller implements IMessageHandler {

    private int errors;

    private Controller() {
    }

    private static final class Holder {
        private static final Controller INSTANCE = new Controller();
    }

    public static Controller gI() {
        return Holder.INSTANCE;
    }

    @Override
    public void onMessage(ISession s, Message _msg) {
        long st = System.currentTimeMillis();
        MySession _session = (MySession) s;
        Player player = _session != null ? _session.player : null;
        try {
            if (!PacketRouter.gI().dispatch(_session, _msg)) {
                Logger.warning("Unhandled packet cmd=" + _msg.command + "\n");
            }
        } catch (Exception e) {
            if (errors < 5) {
                errors++;
                Logger.logException(Controller.class, e);
                if (player != null) {
                    //Logger.warning("Player: " + player.name + "\n");
                }
                Logger.errorln("Lỗi function: 'onMessage'\n");
                Logger.errorln("Lỗi controller message command: " + _msg.command + "\n");
            }
        } finally {
            _msg.cleanup();
            _msg.dispose();
            long timeDo = System.currentTimeMillis() - st;
            if (timeDo > 10000) {
                //Logger.warning(_msg.command + " - TimeOut: " + timeDo + " ms\n");
            }
        }
    }

    public void messageNotLogin(MySession session, Message msg) {
        if (msg != null) {
            try {
                byte cmd = msg.reader().readByte();
                switch (cmd) {
                    case 0:
                        session.login(msg.reader().readUTF(), msg.reader().readUTF());
                        break;
                    case 2:
                        Service.gI().setClientType(session, msg);
                        break;
                    default:
                        break;
                }
            } catch (IOException e) {
                session.disconnect();
//                Logger.logException(Controller.class, e);
            }
        }
    }

    public void messageNotMap(MySession _session, Message _msg) {
        if (_msg != null) {
            Player player = null;
            try {
                player = _session.player;
                byte cmd = _msg.reader().readByte();
                switch (cmd) {
                    case 2:
                        createChar(_session, _msg);
                        break;
                    case 6:
                        DataGame.updateMap(_session);
                        break;
                    case 7:
                        DataGame.updateSkill(_session);
                        break;
                    case 8:
                        ItemData.updateItem(_session);
                        break;
                    case 10:
                        DataGame.sendMapTemp(_session, _msg.reader().readUnsignedByte());
                        break;
                    case 13:
                        //client ok
                        if (player != null && player.isPl()) {
                            Service.gI().player(player);
                            Service.gI().Send_Caitrang(player);

                            // -64 my flag bag
                            Service.gI().sendFlagBag(player);

                            // -113 skill shortcut
                            player.playerSkill.sendSkillShortCut();
                            // item time
                            ItemTimeService.gI().sendAllItemTime(player);

                            // send thong bao map tuong lai
                          //  TaskService.gI().sendInfoMapTuongLai(player);

                            // -70 thông báo bigmessage
                            sendThongBaoServer(player);

                            if (TaskService.gI().getIdTask(player) == ConstTask.TASK_0_0) {
                                NpcService.gI().createTutorial(player, -1,
                                        "Chào Mừng " + player.name + " Đến Với: " + ServerManager.NAME + "\n"
                                        + "Nhiệm vụ đầu tiên của bạn là di chuyển\n"
                                        + "Bạn hãy di chuyển nhân vật theo mũi tên chỉ hướng");
                            } else {
                                // -70 thông báo bigmessage
                                //sendThongBaoServer(player);
                            }

                            if (player.inventory.body.getLinhThu().isNotNullItem()) {
                                Service.gI().sendChibi(player);
                            }
                            player.zone.mapInfo(player);
                            if (player.getSession().version >= 220) {
                                for (Skill skill : player.playerSkill.skills) {
                                    if (skill.currLevel <= 0 || skill.template.type != 4) {
                                        continue;
                                    }
                                    SkillService.gI().sendCurrLevelSpecial(player, skill);
                                }
                            }
                            Service.gI().sendTimeSkill(player);
                            TrainingService.gI().tnsmLuyenTapUp(player);
                            player.sendNewPet();
                            if (player.getSession() != null && player.getSession().tongnap > 0) {
                                AchievementService.gI().checkDoneTask(player, ConstAchievement.LAN_DAU_NAP_NGOC);
                            }
                        }
                        break;
                    default:
                        break;
                }
            } catch (Exception e) {
                Logger.logException(Controller.class, e);
            } finally {
                if (_msg != null) {
                    _msg.cleanup();
                }
            }
        }
    }

    public void messageSubCommand(MySession _session, Message _msg) {
        if (_msg != null) {
            Player player = null;
            try {
                player = _session.player;
                byte command = _msg.reader().readByte();
                switch (command) {
                    case 16:
                        byte type = _msg.reader().readByte();
                        short point = _msg.reader().readShort();
                        if (player != null && player.nPoint != null) {
                            player.nPoint.increasePoint(type, point);
                        }
                        break;
                    case 18:
                        byte typePet = _msg.reader().readByte();
                        short pointPet = _msg.reader().readShort();
                        if (player != null && player.pet != null && player.pet.nPoint != null) {
                            player.pet.nPoint.increasePoint(typePet, pointPet);
                        }
                        break;
                    case 64:
                        int playerId = _msg.reader().readInt();
                        int menuId = _msg.reader().readShort();
                        SubMenuService.gI().controller(player, playerId, menuId);
                        break;
                    default:
                        break;
                }
            } catch (Exception e) {
                Logger.logException(Controller.class, e);
            } finally {
                if (_msg != null) {
                    _msg.cleanup();
                }
            }
        }
    }

    private void sendThongBaoServer(Player player) {
        Service.gI().sendThongBaoFromAdmin(player, "X3 Kinh nghiệm đến hết ngày 11/5."
                + "\nSự kiện Goku Day."
                + "\nĐua TOP nhận quà cực khủng."
                + "\nTích điềm đổi quà."
                + "\nChi tiết xem tại diễn đàn, fanpage.");
    }

    public void createChar(MySession session, Message msg) {
        if (!Maintenance.isRunning) {
            boolean created = false;
            try {
                String name = msg.reader().readUTF();
                int gender = msg.reader().readByte();
                int hair = msg.reader().readByte();
                if (name.length() >= 5 && name.length() <= 10) {
                    if (PlayerRepository.isNameExist(name)) {
                        Service.gI().sendThongBaoOK(session, "Tên nhân vật đã tồn tại");
                    } else {
                        if (Util.haveSpecialCharacter(name)) {
                            Service.gI().sendThongBaoOK(session, "Tên nhân vật không được chứa ký tự đặc biệt");
                        } else {
                            boolean isNotIgnoreName = true;
                            for (String n : ConstIgnoreName.IGNORE_NAME) {
                                if (name.equals(n)) {
                                    Service.gI().sendThongBaoOK(session, "Tên nhân vật đã tồn tại");
                                    isNotIgnoreName = false;
                                    break;
                                }
                            }
                            if (isNotIgnoreName) {
                                created = PlayerRepository.createNewPlayer(session.userId, name.toLowerCase(), (byte) gender, hair);
                            }
                        }
                    }
                } else {
                    Service.gI().sendThongBaoOK(session, "Tên nhân vật chỉ đồng ý các ký tự a-z, 0-9 và chiều dài từ 5 đến 10 ký tự");
                }
            } catch (Exception e) {
                Logger.logException(Controller.class, e);
            }
            if (created) {
                session.login(session.uu, session.pp);
            }
        }
    }

    public void login2(MySession session, Message msg) {
        Service.gI().sendThongBaoOK(session, "Truy Cập: " + ServerManager.DOMAIN + "\n Đề Đăng Ký & Tải Game");
    }

    public void sendInfo(MySession session) {
        try {
            Player player = session.player;
            DataGame.sendTileSetInfo(session);
            IntrinsicService.gI().sendInfoIntrinsic(player);
            Service.gI().point(player);
            TaskService.gI().sendTaskMain(player);
            Service.gI().clearMap(player);
            ClanService.gI().sendMyClan(player);
            PlayerService.gI().sendMaxStamina(player);
            PlayerService.gI().sendCurrentStamina(player);
            Service.gI().sendDanhQuaiNhanNgoc(player);
            Service.gI().sendNangDong(player);
            Service.gI().sendHavePet(player);
            Service.gI().sendTopRank(player);
            if (player.superRank != null && player.superRank.rank < 1) {
                player.superRank.rank = SuperRankRepository.getRank((int) player.id);
                player.superRank.lastRewardTime = System.currentTimeMillis();
                SuperRankRepository.insertData(player);
            }
            ServerNotify.gI().sendNotifyTab(player);
            player.setClothes.setup();
            if (player.pet != null) {
                player.pet.setClothes.setup();
            }
            ItemTimeService.gI().sendCanAutoPlay(player);
        } catch (Exception e) {
            Logger.logException(Controller.class, e, "Loi sendInfo session IP: " + (session != null ? session.getIP() : "unknown"));
        }
    }

    public void finishUpdate(Player player) {
        if (player.getSession() != null) {
            player.getSession().finishUpdate = true;
        }
    }
}
