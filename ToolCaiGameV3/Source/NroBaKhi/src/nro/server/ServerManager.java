package nro.server;

import java.io.IOException;
import nro.shared.concurrency.GameScheduler;
import nro.repositories.PlayerRepository;
import nro.repositories.PlayerSaveQueue;
import nro.repositories.ShopRepository;
import nro.models.boss.Boss_Manager.BossManager;
import nro.models.boss.Boss_Manager.OtherBossManager;
import nro.models.boss.Boss_Manager.TreasureUnderSeaManager;
import nro.models.boss.Boss_Manager.SnakeWayManager;
import nro.models.boss.Boss_Manager.RedRibbonHQManager;
import nro.models.boss.Boss_Manager.GasDestroyManager;
import nro.models.boss.Boss_Manager.YardartManager;
import nro.models.boss.Boss_Manager.SkillSummonedManager;
import nro.interfaces.ISession;
import nro.network.Network;
import nro.network.MyKeyHandler;
import nro.network.MySession;
import nro.network.SessionManager;
import nro.services.dungeon.NgocRongNamecService;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import java.util.*;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledFuture;
import java.util.concurrent.TimeUnit;
import nro.systems.matches.giai_dau.The23rdMartialArtCongressManager;
import nro.systems.matches.giai_dau.DeathOrAliveArenaManager;
import nro.systems.matches.giai_dau.WorldMartialArtsTournamentManager;
import nro.network.MessageSendCollect;
import nro.server.managers.SuperRankManager;
import nro.server.managers.GiftCodeManager;
import nro.interfaces.ISessionAcceptHandler;
import nro.models.boss.Boss_Manager.BrolyManager;
import nro.models.event.EventManager;
import nro.models.bot.BotManager;
import nro.models.boss.Boss_Manager.FinalBossManager;
import nro.server.managers.ShenronEventManager;
import nro.systems.minigame.ChonAiDay_Gem;
import nro.systems.minigame.ChonAiDay_Gold;
import nro.systems.minigame.ConSoMayManGem;
import nro.systems.minigame.ConSoMayManGold;
import nro.services.ClanService;
import nro.services.TaskService;
import nro.models.shop.ShopTab;
import nro.models.shop.ky_gui.ConsignShopManager;

/**
 *
 * @author By Mr Blue
 *
 */
public class ServerManager {

    public static String timeStart;
    public static final Map<String, Integer> CLIENTS = new java.util.concurrent.ConcurrentHashMap<>();
    public static String NAME_SERVER = "NroBaKhi";
    public static String DOMAIN = "Server 1";
    public static String NAME = "NroBaKhi";
    public static String IP = "36.50.135.149";
    public static int PORT = 14445;
    public static int EVENT_SEVER = 0;
    private static ServerManager instance;
    public static boolean isRunning;
    private ScheduledFuture<?> topUpdater;

    public void init() {
        Manager.gI();
        //TaskService.gI().loadTask();
        PlayerRepository.gI().deleteTransactionHistory();
    }

    public static ServerManager gI() {
        if (instance == null) {
            instance = new ServerManager();
            instance.init();
        }
        return instance;
    }

    public static void main(String[] args) {
        try {
            timeStart = TimeUtil.getTimeNow("dd/MM/yyyy HH:mm:ss");
            //ShopTab.loadItem();
            new Thread(() -> {
                try {
                    ServerManager.gI().run();
                } catch (Exception e) {
                    Logger.logException(ServerManager.class, e);
                }
            }, "ServerMain").start();

            activeCommandLine();
        } catch (Exception e) {
            Logger.logException(ServerManager.class, e);
        }
    }

    public static void logException(Class<?> clazz, Exception e) {
        System.err.println("Lỗi tại " + clazz.getSimpleName() + ": " + e.getMessage());
        e.printStackTrace();
    }

    public void run() {
        try {
            isRunning = true;
            activeServerSocket();

            // Gửi các nhiệm vụ cập nhật theo từng dịch vụ qua GameScheduler
            GameScheduler.gI().execute(NgocRongNamecService.gI());
            GameScheduler.gI().execute(SuperRankManager.gI());
            GameScheduler.gI().execute(The23rdMartialArtCongressManager.gI());
            GameScheduler.gI().execute(DeathOrAliveArenaManager.gI());
            GameScheduler.gI().execute(WorldMartialArtsTournamentManager.gI());
            AutoMaintenance.AutoMaintenance = true;
            AutoMaintenance.gI().start();
            SessionManager.gI().startCleanupThread();
            GameScheduler.gI().execute(ShenronEventManager.gI());
            nro.models.map.timed_map.TimedMapManager.gI().start();

            BossManager.gI().loadBoss();
            Manager.MAPS.forEach(nro.models.map.Map::initBoss);
            EventManager.gI().init();

            GameScheduler.gI().execute(BossManager.gI());
            GameScheduler.gI().execute(YardartManager.gI());
            GameScheduler.gI().execute(FinalBossManager.gI());
            GameScheduler.gI().execute(SkillSummonedManager.gI());
            GameScheduler.gI().execute(BrolyManager.gI());
            GameScheduler.gI().execute(OtherBossManager.gI());
            GameScheduler.gI().execute(RedRibbonHQManager.gI());
            GameScheduler.gI().execute(TreasureUnderSeaManager.gI());
            GameScheduler.gI().execute(SnakeWayManager.gI());
            GameScheduler.gI().execute(GasDestroyManager.gI());

            GameScheduler.gI().execute(BotManager.gI());
            GameScheduler.gI().execute(ChonAiDay_Gem.gI());
            GameScheduler.gI().execute(ChonAiDay_Gold.gI());
            GameScheduler.gI().execute(ConSoMayManGold.gI());
            GameScheduler.gI().execute(ConSoMayManGem.gI());

            startTopUpdater();
            GameScheduler.gI().scheduleWithFixedDelay(
                    () -> GiftCodeManager.gI().pollReloadRequests(), 5, 5, TimeUnit.SECONDS);
            GameScheduler.gI().scheduleWithFixedDelay(
                    () -> ShopRepository.gI().pollReloadRequests(), 5, 5, TimeUnit.SECONDS);
        } catch (Exception e) {
            Logger.logException(this.getClass(), e);
        }
    }

    private void startTopUpdater() {
        topUpdater = GameScheduler.gI().scheduleAtFixedRate(() -> {
            if (shouldUpdateTop()) {
                updateTop();
                Manager.resetTopFlags();
            }
        }, 0, 3000, TimeUnit.MILLISECONDS);
    }

    private boolean shouldUpdateTop() {
        return Manager.isTopMaydamChanged
                || Manager.isTopSukienChanged
                || Manager.isTopSukien1Changed
                || Manager.isTopSukien2Changed
                || Manager.isTopWhisChanged;
    }

    private void stopTopUpdater() {
        if (topUpdater != null && !topUpdater.isCancelled()) {
            topUpdater.cancel(false);
            System.out.println("Top updater stopped.");
        }
    }

    private void updateTop() {
        try {
            if (Manager.isTopMaydamChanged) {
                Manager.Topmaydam = Manager.realTop(Manager.queryTopmaydam);
            }
            if (Manager.isTopSukienChanged) {
                Manager.Topsukien = Manager.realTop(Manager.queryTopsukien);
            }
            if (Manager.isTopSukien1Changed) {
                Manager.Topsukien1 = Manager.realTop(Manager.queryTopsukien1);
            }
            if (Manager.isTopSukien2Changed) {
                Manager.Topsukien2 = Manager.realTop(Manager.queryTopsukien2);
            }
            if (Manager.isTopWhisChanged) {
                Manager.Topwhis = Manager.realTop(Manager.queryTopwhis);
            }

            Manager.resetTopFlags();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    public void activeServerSocket() {
        try {
            Network.gI().init().setAcceptHandler(new ISessionAcceptHandler() {
                @Override
                public void sessionInit(ISession is) {
                    if (!canConnectWithIp(is.getIP())) {
                        is.disconnect();
                        return;
                    }
                    is.setMessageHandler(Controller.gI())
                            .setSendCollect(new MessageSendCollect())
                            .setKeyHandler(new MyKeyHandler())
                            .startCollect();
                }

                @Override
                public void sessionDisconnect(ISession session) {
                    Client.gI().kickSession((MySession) session);
                    disconnect((MySession) session);
                }
            }).setTypeSessioClone(MySession.class)
                    .setDoSomeThingWhenClose(() -> {
                        Logger.error("SERVER CLOSE\n");
                        System.exit(0);
                    })
                    .start(PORT);
        } catch (Exception e) {
            Logger.error("Lỗi khi khởi động máy chủ: " + e.getMessage());
        }
    }

    private boolean canConnectWithIp(String ipAddress) {
        if (ipAddress == null) {
            return false;
        }
        int count = CLIENTS.compute(ipAddress, (k, v) -> (v == null) ? 1 : v + 1);
        if (count > Manager.MAX_PER_IP) {
            CLIENTS.computeIfPresent(ipAddress, (k, v) -> (v > 1) ? v - 1 : null);
            return false;
        }
        return true;
    }

    public void disconnect(MySession session) {
        if (session != null && session.getIP() != null) {
            CLIENTS.computeIfPresent(session.getIP(), (k, v) -> (v > 1) ? v - 1 : null);
        }
    }

    public void resetNhanQuaHangNgay() {
        // Cột checkNhanQua đã được loại bỏ khỏi bảng player trong CSDL chuẩn nrobakhi
        Logger.log(Logger.YELLOW, "Bỏ qua reset nhận quà hằng ngày: Cột checkNhanQua đã được loại bỏ khỏi bảng player.\n");
    }

    public void close() {
        isRunning = false;
        try {
            ClanService.gI().close();
        } catch (Exception e) {
            Logger.error("Lỗi save clan!\n");
        }
        try {
            ConsignShopManager.gI().save();
        } catch (Exception e) {
            Logger.error("Lỗi save shop ký gửi!\n");
        }
        Client.gI().close();
        PlayerSaveQueue.gI().flushAll();
        GameScheduler.gI().shutdown();
        Logger.success("SUCCESSFULLY MAINTENANCE!\n");

        try {
            Runtime.getRuntime().exec("cmd /c start restart_server.bat");
        } catch (IOException e) {
            e.printStackTrace();
        }
        System.exit(0);
    }

    private static void activeCommandLine() {
        Scanner sc = new Scanner(System.in);
        while (true) {
            String line = sc.nextLine();
            switch (line) {
                case "bt":
                    Maintenance.gI().startSeconds(5);
                    break;
                case "bat":
                    AutoMaintenance.AutoMaintenance = true;
                    System.out.println("Đã bật chế độ bảo trì tự động.");
                    break;
                case "tat":
                    AutoMaintenance.AutoMaintenance = false;
                    System.out.println("Đã tắt chế độ bảo trì tự động.");
                    break;
                case "run":
                try {
                    ProcessBuilder pb = new ProcessBuilder("cmd", "/c", "run.bat");
                    pb.inheritIO();
                    pb.start();
                    System.out.println("Đã chạy run.bat");
                } catch (IOException e) {
                    System.out.println("Lỗi khi chạy run.bat: " + e.getMessage());
                }
                break;
                default:
                    System.out.println("Lệnh không hợp lệ.");
                    break;
            }
        }
    }

}
