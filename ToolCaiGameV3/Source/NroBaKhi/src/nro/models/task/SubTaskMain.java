package nro.models.task;

import org.json.simple.JSONObject;
import org.json.simple.JSONValue;

/**
 * Bước nhiệm vụ con (tương thích bảng task_sub_template_new).
 *
 * @author By Mr Blue / Refactored for NgocRongBaKhi
 */
public class SubTaskMain {

    public int step;

    public short count;

    public String name;

    public short maxCount;

    public long maxCountLong;

    public String notify;

    public String objectiveType;

    public String byPlanetJson;

    public byte npcId = -1;

    public short mapId = -1;

    public SubTaskMain() {
    }

    public SubTaskMain(SubTaskMain stm) {
        this.step = stm.step;
        this.count = 0;
        this.name = stm.name;
        this.maxCount = stm.maxCount;
        this.maxCountLong = stm.maxCountLong;
        this.npcId = stm.npcId;
        this.mapId = stm.mapId;
        this.notify = stm.notify;
        this.objectiveType = stm.objectiveType;
        this.byPlanetJson = stm.byPlanetJson;
    }

    public JSONObject parseByPlanet() {
        if (byPlanetJson == null || byPlanetJson.trim().isEmpty()) {
            return null;
        }
        try {
            Object parsed = JSONValue.parse(byPlanetJson);
            if (parsed instanceof JSONObject obj) {
                return obj;
            }
        } catch (Exception ignored) {
        }
        return null;
    }

    public boolean isClanShare() {
        JSONObject obj = parseByPlanet();
        if (obj == null) {
            return false;
        }
        Object v = obj.get("clan_share");
        return v instanceof Boolean b && b;
    }

    public int resolveIntParam(String key, byte gender, int defaultValue) {
        JSONObject obj = parseByPlanet();
        if (obj == null) {
            return defaultValue;
        }
        Object raw = obj.get(key);
        if (raw == null) {
            return defaultValue;
        }
        if (raw instanceof Number n) {
            return n.intValue();
        }
        if (raw instanceof JSONObject perPlanet) {
            Object planetVal = perPlanet.get(String.valueOf(gender));
            if (planetVal instanceof Number pn) {
                return pn.intValue();
            }
            if (planetVal != null) {
                try {
                    return Integer.parseInt(planetVal.toString().trim());
                } catch (NumberFormatException ignored) {
                }
            }
        }
        try {
            return Integer.parseInt(raw.toString().trim());
        } catch (NumberFormatException ignored) {
            return defaultValue;
        }
    }

    public long resolveLongParam(String key, long defaultValue) {
        JSONObject obj = parseByPlanet();
        if (obj == null) {
            return defaultValue;
        }
        Object raw = obj.get(key);
        if (raw instanceof Number n) {
            return n.longValue();
        }
        if (raw != null) {
            try {
                return Long.parseLong(raw.toString().trim());
            } catch (NumberFormatException ignored) {
            }
        }
        return defaultValue;
    }

    public double resolveDoubleParam(String key, double defaultValue) {
        JSONObject obj = parseByPlanet();
        if (obj == null) {
            return defaultValue;
        }
        Object raw = obj.get(key);
        if (raw instanceof Number n) {
            return n.doubleValue();
        }
        if (raw != null) {
            try {
                return Double.parseDouble(raw.toString().trim());
            } catch (NumberFormatException ignored) {
            }
        }
        return defaultValue;
    }
}