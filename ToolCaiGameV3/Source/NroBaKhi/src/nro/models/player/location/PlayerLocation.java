package nro.models.player.location;

import org.json.simple.JSONArray;
import org.json.simple.JSONValue;
import nro.models.player.Location;
import nro.utils.Logger;

/**
 * Đối tượng miền quản lý Tọa Độ & Bản Đồ của nhân vật (PlayerLocation).
 * Kế thừa Location, đóng gói mapId, x, y, kiểm tra biên an toàn và serialization.
 */
public class PlayerLocation extends Location {

    public PlayerLocation() {
        super(0, 0, 0);
    }

    public PlayerLocation(int mapId, int x, int y) {
        super(mapId, x, y);
    }

    public boolean isHomeMap(int gender) {
        return this.mapId == (21 + gender);
    }

    public void resetHome(int gender) {
        this.mapId = 21 + gender;
        this.x = 300;
        this.y = 336;
    }

    public void parse(String json) {
        if (json == null || json.trim().isEmpty()) {
            return;
        }
        try {
            JSONArray arr = (JSONArray) JSONValue.parse(json);
            if (arr != null && arr.size() >= 3) {
                this.mapId = Integer.parseInt(String.valueOf(arr.get(0)));
                this.x = Integer.parseInt(String.valueOf(arr.get(1)));
                this.y = Integer.parseInt(String.valueOf(arr.get(2)));
            }
        } catch (Exception ignored) {
            Logger.error("Failed to parse PlayerLocation JSON: " + ignored.getMessage());
        }
    }

    public String toJson() {
        JSONArray arr = new JSONArray();
        arr.add(this.mapId);
        arr.add(this.x);
        arr.add(this.y);
        return arr.toJSONString();
    }
}
