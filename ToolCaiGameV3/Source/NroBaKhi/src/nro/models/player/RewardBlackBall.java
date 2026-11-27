package nro.models.player;

import java.util.Arrays;
import nro.server.Manager;
import nro.services.Service;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Quản lý phần thưởng Ngọc Rồng Sao Đen của người chơi.
 * Lưu trữ trạng thái 7 viên sao đen (1..7 sao) đoạt được trong ngày.
 * Chu kỳ reset tự động vào 20h00 hàng ngày (khi sự kiện Đại Chiến Sao Đen bắt đầu).
 */
public class RewardBlackBall {

    private Player player;
    public int[] quantilyBlackBall; // 7 viên sao đen (index 0..6: 0 = chưa có, 1 = đã đoạt được)

    public RewardBlackBall(Player player) {
        this.player = player;
        this.quantilyBlackBall = new int[7];
    }

    /**
     * Reset toàn bộ 7 viên sao đen về 0
     */
    public void reset() {
        if (this.quantilyBlackBall != null) {
            Arrays.fill(this.quantilyBlackBall, 0);
        }
    }

    /**
     * Lấy thời gian còn lại (ms) của phần thưởng sao đen trong ngày (đến 20h00 tối)
     */
    public long getRemainingTime() {
        return TimeUtil.getRemainingTimeUntilBlackBallWar();
    }

    /**
     * Trao thưởng sao đen (star: 1..7)
     */
    public void reward(byte star) {
        if (star < 1 || star > 7) {
            return;
        }
        if (this.quantilyBlackBall == null) {
            this.quantilyBlackBall = new int[7];
        }
        this.quantilyBlackBall[star - 1] = 1;
        // Cập nhật chỉ số nếu ngoài giờ đại chiến (sau 21h00)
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
     * Quy tắc: Có hiệu lực ngoài khung giờ đại chiến (sau 21h00 đến trước 20h00 hôm sau)
     * và người chơi/bang hội đã đoạt được viên sao tương ứng.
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
        return this.quantilyBlackBall[star - 1] > 0;
    }

    /**
     * Tự động cộng các chỉ số thưởng của Ngọc Rồng Đen vào NPoint khi mặc đồ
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
     * Hỗ trợ:
     * - Chuẩn mới: Mảng 7 số nguyên [s1, s2, s3, s4, s5, s6, s7]
     * - Tương thích ngược: Mảng 8 phần tử [timeExpire, s1..s7]
     * - Tương thích ngược: Mảng 7 chuỗi JSON lồng nhau cũ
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
            boolean isLegacyNested = (firstObj instanceof String && ((String) firstObj).startsWith("["));

            if (isLegacyNested) {
                // Tương thích ngược: Định dạng cũ (7 chuỗi JSON con lồng nhau)
                for (int i = 0; i < dataArray.size() && i < 7; i++) {
                    String subStr = String.valueOf(dataArray.get(i));
                    JSONArray dataBlackBall = (JSONArray) JSONValue.parse(subStr);
                    if (dataBlackBall != null) {
                        int qty = 0;
                        if (dataBlackBall.size() > 2 && dataBlackBall.get(2) != null) {
                            try {
                                qty = Integer.parseInt(String.valueOf(dataBlackBall.get(2)));
                            } catch (Exception e) {
                                qty = 0;
                            }
                        }
                        this.quantilyBlackBall[i] = qty;
                        dataBlackBall.clear();
                    }
                }
            } else if (dataArray.size() >= 8) {
                // Tương thích ngược: Định dạng 8 phần tử (index 0 là timestamp cũ, 1..7 là sao)
                for (int i = 0; i < 7; i++) {
                    this.quantilyBlackBall[i] = Integer.parseInt(String.valueOf(dataArray.get(i + 1)));
                }
            } else {
                // Chuẩn mới: Đúng 7 số nguyên [s1, s2, s3, s4, s5, s6, s7]
                for (int i = 0; i < 7 && i < dataArray.size(); i++) {
                    this.quantilyBlackBall[i] = Integer.parseInt(String.valueOf(dataArray.get(i)));
                }
            }
        } catch (Exception e) {
            Logger.logException(RewardBlackBall.class, e, "Lỗi nạp dữ liệu data_black_ball: " + jsonString);
        }
    }

    /**
     * Đóng gói dữ liệu thành chuỗi JSON chuẩn mới: [s1, s2, s3, s4, s5, s6, s7]
     */
    public String toJSONString() {
        JSONArray arr = new JSONArray();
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
