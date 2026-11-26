package nro.models.player;

import nro.server.Manager;
import nro.services.Service;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 *
 * @author By Mr Blue
 * 
 */

public class RewardBlackBall {

    private static final int TIME_REWARD = 79200000;

    public static final int TIME_WAIT = 3600000;
    public static long time8h;
    private Player player;

    public long timeOutOfDateReward; // Mốc timestamp hết hạn chung của bộ ngọc rồng đen (ms)
    public int[] quantilyBlackBall;  // 7 viên sao đen (index 0..6: 0 = chưa có, 1 = đã đoạt được)

    public RewardBlackBall(Player player) {
        this.player = player;
        this.timeOutOfDateReward = 0;
        this.quantilyBlackBall = new int[7];
        time8h = TimeUtil.getStartTimeBlackBallWar();
    }

    /**
     * Lấy mốc thời gian hết hạn chung của bộ ngọc rồng đen (79.200.000 ms = 22 tiếng)
     */
    public long getCommonExpiryTime() {
        return this.timeOutOfDateReward;
    }

    /**
     * Lấy thời gian còn lại (ms) của bộ ngọc rồng đen
     */
    public long getRemainingTime() {
        return Math.max(0, this.timeOutOfDateReward - System.currentTimeMillis());
    }

    public void reward(byte star) {
        if (star < 1 || star > 7) {
            return;
        }
        if (this.quantilyBlackBall == null) {
            this.quantilyBlackBall = new int[7];
        }
        this.quantilyBlackBall[star - 1] = 1;
        // Đồng bộ duy nhất 1 mốc thời gian hết hạn chung (22 tiếng) cho tất cả các sao đạt được
        if (this.timeOutOfDateReward <= System.currentTimeMillis()) {
            this.timeOutOfDateReward = System.currentTimeMillis() + TIME_REWARD;
        }
        // Chỉ cập nhật chỉ số nếu sự kiện đã kết thúc (sau 21h00)
        if (player != null && !TimeUtil.isBlackBallWarOpen()) {
            player.nPoint.calPoint();
            Service.gI().point(player);
        }
    }

    public void getRewardSelect(byte select) {
        if (TimeUtil.isBlackBallWarOpen()) {
            Service.gI().sendThongBao(player, "Sau 21h kết thúc sự kiện mới có thể nhận thưởng!");
            return;
        }
        int index = 0;
        for (int i = 0; i < 7; i++) {
            if (isRewardActive(i + 1)) {
                index++;
                if (index == select + 1) {
                    getReward(i + 1);
                    break;
                }
            }
        }
    }

    private void getReward(int star) {
        if (TimeUtil.isBlackBallWarOpen()) {
            Service.gI().sendThongBao(player, "Sau 21h kết thúc sự kiện mới có thể nhận thưởng!");
            return;
        }
        if (isRewardActive(star)) {
            long timeLeft = getRemainingTime();
            String strTime = TimeUtil.convertTime((int) (timeLeft / 1000));
            Service.gI().sendThongBao(player, "Chỉ số thưởng " + star + " sao đen đã được tự động kích hoạt!\n(Thời gian còn lại: " + strTime + ")");
            if (player != null && player.nPoint != null) {
                player.nPoint.calPoint();
                Service.gI().point(player);
            }
        } else {
            Service.gI().sendThongBao(player, "Phần thưởng đã hết hạn hoặc chưa đạt được!");
        }
    }

    /**
     * Kiểm tra thưởng ngọc rồng đen (từ 1 đến 7 sao) còn hiệu lực hay không.
     * Quy tắc: Chỉ có hiệu lực sau khi sự kiện Đại Chiến Sao Đen kết thúc (sau 21h00)
     * và thời gian hiện tại chưa vượt quá mốc hết hạn chung timeOutOfDateReward.
     * @param star Số sao từ 1 đến 7
     * @return true nếu còn thời hạn và sự kiện đã kết thúc
     */
    public boolean isRewardActive(int star) {
        if (this.quantilyBlackBall == null || star < 1 || star > 7) {
            return false;
        }
        // Trong giờ đại chiến (20h - 21h): tạm thời không kích hoạt để đảm bảo công bằng
        if (TimeUtil.isBlackBallWarOpen()) {
            return false;
        }
        // Kiểm tra hết hạn chung
        if (this.timeOutOfDateReward <= System.currentTimeMillis()) {
            this.timeOutOfDateReward = 0;
            this.quantilyBlackBall[star - 1] = 0;
            return false;
        }
        return this.quantilyBlackBall[star - 1] > 0;
    }

    /**
     * Tự động cộng các chỉ số thưởng của Ngọc Rồng Đen vào NPoint khi mặc đồ
     * Lấy động từ bảng reward_black_ball đã nạp vào Manager.REWARD_BLACK_BALLS
     */
    public void applyRewardStats(NPoint point) {
        if (point == null || Manager.REWARD_BLACK_BALLS == null) {
            return;
        }
        for (RewardBlackBallTemplate reward : Manager.REWARD_BLACK_BALLS) {
            if (reward != null && isRewardActive(reward.star)) {
                reward.apply(point);
            }
        }
    }

    /**
     * Nạp dữ liệu từ chuỗi JSON cột data_black_ball
     * Tự động nhận diện định dạng mới [timeExpire, s1..s7] lẫn định dạng cũ và kiểm tra hết hạn.
     */
    public void loadData(String jsonString) {
        if (jsonString == null || jsonString.isEmpty()) {
            return;
        }
        try {
            JSONArray dataArray = (JSONArray) JSONValue.parse(jsonString);
            if (dataArray == null || dataArray.isEmpty()) {
                return;
            }
            Object firstObj = dataArray.get(0);
            boolean isNewFormat = (dataArray.size() >= 8 && !(firstObj instanceof String && ((String) firstObj).startsWith("[")));
            if (isNewFormat) {
                this.timeOutOfDateReward = Long.parseLong(String.valueOf(dataArray.get(0)));
                for (int i = 0; i < 7; i++) {
                    if (i + 1 < dataArray.size()) {
                        this.quantilyBlackBall[i] = Integer.parseInt(String.valueOf(dataArray.get(i + 1)));
                    } else {
                        this.quantilyBlackBall[i] = 0;
                    }
                }
            } else {
                // Tương thích ngược: Định dạng cũ (7 chuỗi JSON con lồng nhau)
                long maxExpire = 0;
                for (int i = 0; i < dataArray.size() && i < 7; i++) {
                    String subStr = String.valueOf(dataArray.get(i));
                    JSONArray dataBlackBall = (JSONArray) JSONValue.parse(subStr);
                    if (dataBlackBall != null) {
                        long expire = Long.parseLong(String.valueOf(dataBlackBall.get(0)));
                        if (expire > maxExpire) {
                            maxExpire = expire;
                        }
                        int qty = 0;
                        if (dataBlackBall.size() > 2 && dataBlackBall.get(2) != null) {
                            try {
                                qty = Integer.parseInt(String.valueOf(dataBlackBall.get(2)));
                            } catch (Exception e) {
                                qty = expire > 0 ? 1 : 0;
                            }
                        } else {
                            qty = expire > 0 ? 1 : 0;
                        }
                        this.quantilyBlackBall[i] = qty;
                        dataBlackBall.clear();
                    }
                }
                this.timeOutOfDateReward = maxExpire;
            }

            // Tự động dọn sạch nếu đã hết hạn
            if (this.timeOutOfDateReward <= System.currentTimeMillis()) {
                this.timeOutOfDateReward = 0;
                for (int i = 0; i < 7; i++) {
                    this.quantilyBlackBall[i] = 0;
                }
            }
        } catch (Exception e) {
            Logger.logException(RewardBlackBall.class, e, "Lỗi nạp dữ liệu data_black_ball");
        }
    }

    /**
     * Đóng gói dữ liệu thành chuỗi JSON chuẩn mới: [timeExpire, s1, s2, s3, s4, s5, s6, s7]
     */
    public String toJSONString() {
        JSONArray arr = new JSONArray();
        if (this.timeOutOfDateReward > 0 && this.timeOutOfDateReward <= System.currentTimeMillis()) {
            this.timeOutOfDateReward = 0;
            if (this.quantilyBlackBall != null) {
                for (int i = 0; i < this.quantilyBlackBall.length; i++) {
                    this.quantilyBlackBall[i] = 0;
                }
            }
        }
        arr.add(this.timeOutOfDateReward);
        for (int i = 0; i < 7; i++) {
            int val = (this.quantilyBlackBall != null && i < this.quantilyBlackBall.length) ? this.quantilyBlackBall[i] : 0;
            arr.add(val);
        }
        return arr.toJSONString();
    }

    public void dispose() {
        this.player = null;
        this.quantilyBlackBall = null;
    }
}
