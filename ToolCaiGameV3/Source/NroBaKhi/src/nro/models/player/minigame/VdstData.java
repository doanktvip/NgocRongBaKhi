package nro.models.player.minigame;

import org.json.simple.JSONArray;
import org.json.simple.JSONValue;

/**
 * Đối tượng miền quản lý dữ liệu Võ Đài Sinh Tử (VDST) cá nhân của người chơi.
 * Đóng gói 4 thuộc tính trước đây lưu dạng mảng JSON thô [haveReward, thoiVang, lastTimePK, timePK].
 */
public class VdstData {

    public boolean haveReward;
    public int thoiVang;
    public long lastTimePK;
    public long timePK;

    public VdstData() {
        reset();
    }

    public void reset() {
        this.haveReward = false;
        this.thoiVang = 0;
        this.lastTimePK = 0L;
        this.timePK = 0L;
    }

    public void resetDaily() {
        this.haveReward = false;
        this.thoiVang = 0;
    }

    public void parse(String json) {
        if (json == null || json.trim().isEmpty()) {
            reset();
            return;
        }
        try {
            JSONArray arr = (JSONArray) JSONValue.parse(json);
            if (arr != null && arr.size() >= 4) {
                this.haveReward = Boolean.parseBoolean(String.valueOf(arr.get(0)));
                this.thoiVang = Integer.parseInt(String.valueOf(arr.get(1)));
                this.lastTimePK = Long.parseLong(String.valueOf(arr.get(2)));
                this.timePK = Long.parseLong(String.valueOf(arr.get(3)));
            } else {
                reset();
            }
        } catch (Exception e) {
            reset();
        }
    }

    public String toJson() {
        JSONArray arr = new JSONArray();
        arr.add(this.haveReward);
        arr.add(this.thoiVang);
        arr.add(this.lastTimePK);
        arr.add(this.timePK);
        return arr.toJSONString();
    }
}
