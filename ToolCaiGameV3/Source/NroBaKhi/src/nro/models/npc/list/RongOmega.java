package nro.models.npc.list;

import nro.consts.ConstMap;
import nro.consts.ConstNpc;
import nro.models.npc.Npc;
import nro.models.player.Player;
import nro.models.player.RewardBlackBallTemplate;
import nro.server.Manager;
import nro.services.map.ChangeMapService;
import nro.services.map.NpcService;
import nro.utils.Logger;
import nro.utils.TimeUtil;

public class RongOmega extends Npc {

    private static final int MAX_STAR = 7;
    private static final int MAP_TRAI_DAT = 24;
    private static final int MAP_NAMEC = 25;
    private static final int MAP_XAYDA = 26;

    private static volatile String cachedTutorialText;

    public RongOmega(int mapId, int status, int cx, int cy, int tempId, int avartar) {
        super(mapId, status, cx, cy, tempId, avartar);
    }

    public static void invalidateTutorialCache() {
        cachedTutorialText = null;
    }

    private boolean isSpaceShipMap(int mapId) {
        return mapId == MAP_TRAI_DAT || mapId == MAP_NAMEC || mapId == MAP_XAYDA;
    }

    private int getActiveStarCount(Player player) {
        if (player == null || player.rewardBlackBall == null) {
            return 0;
        }
        int count = 0;
        for (int i = 1; i <= MAX_STAR; i++) {
            if (player.rewardBlackBall.isRewardActive(i)) {
                count++;
            }
        }
        return count;
    }

    @Override
    public void openBaseMenu(Player player) {
        if (!canOpenNpc(player) || !isSpaceShipMap(this.mapId)) {
            return;
        }
        if (player == null || player.rewardBlackBall == null) {
            this.createOtherMenu(player, ConstNpc.MENU_NOT_OPEN_BDW, "Ta có thể giúp gì cho ngươi?", "Hướng\ndẫn\nthêm", "Từ chối");
            return;
        }

        try {
            if (TimeUtil.isBlackBallWarOpen()) {
                this.createOtherMenu(player, ConstNpc.MENU_OPEN_BDW,
                        "Đường đến với ngọc rồng sao đen đã mở, ngươi có muốn tham gia không?\n(Sau 21h kết thúc sự kiện mới có thể nhận thưởng)",
                        "Hướng\ndẫn\nthêm", "Tham gia", "Từ chối");
                return;
            }

            int activeCount = getActiveStarCount(player);
            if (activeCount > 0) {
                long timeLeft = player.rewardBlackBall.getRemainingTime();
                String strTime = TimeUtil.convertTime((int) (timeLeft / 1000));
                this.createOtherMenu(player, ConstNpc.MENU_NOT_OPEN_BDW,
                        "Ngươi đang có " + activeCount + " phần thưởng ngọc sao đen (Hiệu lực: " + strTime + "), có muốn xem không?",
                        "Hướng\ndẫn\nthêm", "Xem\nthưởng", "Từ chối");
            } else {
                this.createOtherMenu(player, ConstNpc.MENU_NOT_OPEN_BDW,
                        "Ta có thể giúp gì cho ngươi?", "Hướng\ndẫn\nthêm", "Từ chối");
            }
        } catch (Exception ex) {
            Logger.logException(RongOmega.class, ex, "Lỗi mở menu rồng Omega player=" + player.name);
        }
    }

    @Override
    public void confirmMenu(Player player, int select) {
        if (!canOpenNpc(player) || player == null || player.rewardBlackBall == null) {
            return;
        }

        try {
            switch (player.idMark.getIndexMenu()) {
                case ConstNpc.MENU_REWARD_BDW ->
                    player.rewardBlackBall.getRewardSelect((byte) select);

                case ConstNpc.MENU_OPEN_BDW -> {
                    switch (select) {
                        case 0 ->
                            NpcService.gI().createTutorial(player, tempId, this.avartar, getTutorialText());
                        case 1 -> {
                            player.idMark.setTypeChangeMap(ConstMap.CHANGE_BLACK_BALL);
                            ChangeMapService.gI().openChangeMapTab(player);
                        }
                        default -> {
                        }
                    }
                }

                case ConstNpc.MENU_NOT_OPEN_BDW -> {
                    if (select == 0) {
                        NpcService.gI().createTutorial(player, tempId, this.avartar, getTutorialText());
                        return;
                    }
                    if (select == 1) {
                        int activeCount = getActiveStarCount(player);
                        if (activeCount == 0) {
                            return; // Người chơi bấm "Từ chối" khi không có thưởng
                        }
                        long timeLeft = player.rewardBlackBall.getRemainingTime();
                        String strTime = TimeUtil.convertTime((int) (timeLeft / 1000));
                        String[] options = new String[activeCount];
                        int idx = 0;
                        for (int i = 1; i <= MAX_STAR; i++) {
                            if (player.rewardBlackBall.isRewardActive(i)) {
                                options[idx++] = i + " sao đen\n(" + strTime + ")";
                            }
                        }
                        this.createOtherMenu(player, ConstNpc.MENU_REWARD_BDW,
                                "Phần thưởng ngọc rồng sao đen của ngươi:\n(Thời gian còn lại: " + strTime + ")",
                                options);
                    }
                }
            }
        } catch (Exception ex) {
            Logger.logException(RongOmega.class, ex, "Lỗi xác nhận menu rồng Omega player=" + player.name);
        }
    }

    /**
     * Lấy nội dung hướng dẫn sự kiện Ngọc Rồng Sao Đen được cache và sinh động từ CSDL
     */
    public static String getTutorialText() {
        String text = cachedTutorialText;
        if (text != null) {
            return text;
        }
        synchronized (RongOmega.class) {
            if (cachedTutorialText == null) {
                cachedTutorialText = buildTutorialText();
            }
            return cachedTutorialText;
        }
    }

    private static String buildTutorialText() {
        StringBuilder sb = new StringBuilder();
        sb.append("Mỗi ngày từ 20h đến 21h các hành tinh có Ngọc Rồng Sao Đen sẽ xảy ra 1 cuộc đại chiến\n")
          .append("Người nào tìm thấy và giữ được Ngọc Rồng Sao Đen sẽ mang phần thưởng về cho bang của mình trong vòng 1 ngày\n")
          .append("Lưu ý mỗi bang có thể chiếm hữu nhiều viên khác nhau nhưng nếu cùng loại cũng chỉ nhận được 1 lần phần thưởng đó. Có 2 cách để thắng:\n")
          .append("1) Giữ ngọc sao đen trên người hơn 5 phút liên tục\n")
          .append("2) Sau 30 phút tham gia tàu sẽ đón về và đang giữ ngọc sao đen trên người\n")
          .append("Các phần thưởng như sau:");

        if (Manager.REWARD_BLACK_BALLS != null && !Manager.REWARD_BLACK_BALLS.isEmpty()) {
            for (RewardBlackBallTemplate reward : Manager.REWARD_BLACK_BALLS) {
                if (reward != null) {
                    sb.append("\b").append(reward.star).append(" sao đen: ").append(reward.getOptionText());
                }
            }
        } else {
            sb.append("\b1 sao đen: Sức đánh +#%")
              .append("\b2 sao đen: HP +#%")
              .append("\b3 sao đen: KI +#%")
              .append("\b4 sao đen: Biến #% tấn công thành HP")
              .append("\b5 sao đen: Biến #% tấn công thành KI")
              .append("\b6 sao đen: +#% tiềm năng, sức mạnh")
              .append("\b7 sao đen: Chí mạng +#%");
        }
        return sb.toString();
    }
}
