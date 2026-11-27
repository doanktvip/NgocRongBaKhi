package nro.repositories;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.models.player.Player;
import nro.repositories.interfaces.ISuperRankRepository;
import nro.systems.matches.dai_hoi_vo_thuat.SuperRankBuilder;
import nro.utils.Logger;
import nro.utils.TimeUtil;
import nro.utils.Util;
import org.json.simple.JSONArray;
import org.json.simple.JSONObject;
import org.json.simple.parser.JSONParser;

/**
 * Repository chuyên trách quản lý dữ liệu giải đấu Siêu Hạng (bảng `super_rank`).
 * Toàn bộ câu lệnh SQL và mapping cột chuẩn hóa 100% theo nrobakhi.sql:
 * id, player_id, name, rank, last_pk_time, last_reward_time, ticket, win_streak, win, lose, history, info
 * 
 * @author NgocRongBaKhi
 */
public class SuperRankRepository implements ISuperRankRepository {

    private static final SuperRankRepository INSTANCE = new SuperRankRepository();

    public static SuperRankRepository gI() {
        return INSTANCE;
    }

    @Override
    public void load(Player player) {
        loadData(player);
    }

    @Override
    public void save(Player player) {
        updatePlayer(player);
    }

    private static final String SELECT_COLS = "player_id, rank, name, info, last_pk_time, last_reward_time, ticket, win_streak, win, lose, history";

    public static List<SuperRankBuilder> getPlayerListInRankRange(int rank, int limit) {
        List<SuperRankBuilder> list = new ArrayList<>();
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("SELECT " + SELECT_COLS + " FROM super_rank WHERE rank <= ? AND rank > 0 ORDER BY rank DESC LIMIT ?", Math.max(rank, 10), limit);
            while (rs.next()) {
                list.add(readData(rs));
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi getPlayerListInRankRange rank=" + rank);
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }

        LocalResultSet rsRand = null;
        try {
            int rand = random(rank);
            if (rand != -1) {
                rsRand = LocalManager.executeQuery("SELECT " + SELECT_COLS + " FROM super_rank WHERE rank = ? LIMIT 1", rand);
                if (rsRand.first()) {
                    list.add(readData(rsRand));
                }
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi random rank=" + rank);
        } finally {
            if (rsRand != null) {
                rsRand.dispose();
            }
        }
        Collections.reverse(list);
        return list;
    }

    public static List<SuperRankBuilder> getPlayerListInRank(int rank, int limit) {
        List<SuperRankBuilder> list = new ArrayList<>();
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("SELECT " + SELECT_COLS + " FROM super_rank WHERE rank > 0 ORDER BY rank ASC LIMIT ?", limit);
            while (rs.next()) {
                list.add(readData(rs));
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi getPlayerListInRank rank=" + rank);
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }

        LocalResultSet rsRange = null;
        try {
            if (rank > 100) {
                rsRange = LocalManager.executeQuery("SELECT " + SELECT_COLS + " FROM super_rank WHERE rank > ? AND rank < ? ORDER BY rank ASC LIMIT 4", rank - 3, rank + 2);
                while (rsRange.next()) {
                    list.add(readData(rsRange));
                }
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi getPlayerListInRank range rank=" + rank);
        } finally {
            if (rsRange != null) {
                rsRange.dispose();
            }
        }
        return list;
    }

    public static int random(int rank) {
        if (rank > 10000) {
            return Util.nextInt(6666, 10000);
        } else if (rank > 6666) {
            return Util.nextInt(3333, 6666);
        } else if (rank > 3333) {
            return Util.nextInt(1000, 3333);
        } else if (rank > 1000) {
            return Util.nextInt(666, 1000);
        } else if (rank > 666) {
            return Util.nextInt(333, 666);
        } else if (rank > 333) {
            return Util.nextInt(100, 333);
        }
        return -1;
    }

    public static SuperRankBuilder readData(LocalResultSet rs) throws Exception {
        SuperRankBuilder superRankbuilder = new SuperRankBuilder();

        if (rs != null) {
            superRankbuilder.setId(rs.getInt("player_id"));
            superRankbuilder.setName(rs.getString("name"));
            superRankbuilder.setRank(rs.getInt("rank"));
            superRankbuilder.setLastPKTime(rs.getLong("last_pk_time"));
            superRankbuilder.setLastTimeReward(rs.getLong("last_reward_time"));
            superRankbuilder.setTicket(rs.getInt("ticket"));

            StringBuilder text = new StringBuilder();
            JSONParser parser = new JSONParser();
            JSONObject info;

            try {
                String infoStr = rs.getString("info");
                if (infoStr != null && !infoStr.isEmpty()) {
                    info = (JSONObject) parser.parse(infoStr);
                    if (info != null) {
                        superRankbuilder.setHead(info.get("head") != null ? ((Long) info.get("head")).intValue() : 0);
                        superRankbuilder.setBody(info.get("body") != null ? ((Long) info.get("body")).intValue() : 0);
                        superRankbuilder.setLeg(info.get("leg") != null ? ((Long) info.get("leg")).intValue() : 0);
                        text.append("HP: ").append(Util.formatNumber(info.get("hp") != null ? ((Long) info.get("hp")).intValue() : 0)).append("\n");
                        text.append("Sức đánh: ").append(Util.formatNumber(info.get("dame") != null ? ((Long) info.get("dame")).intValue() : 0)).append("\n");
                        text.append("Giáp: ").append(Util.formatNumber(info.get("def") != null ? ((Long) info.get("def")).intValue() : 0)).append("\n");
                    }
                }
            } catch (Exception e) {
                Logger.logException(SuperRankRepository.class, e, "Lỗi parse info super rank id=" + superRankbuilder.getId());
            }

            JSONArray historyList;
            int win = rs.getInt("win");
            int lose = rs.getInt("lose");
            boolean hasHistory = false;

            try {
                String historyStr = rs.getString("history");
                if (historyStr != null && !historyStr.isEmpty()) {
                    historyList = (JSONArray) parser.parse(historyStr);
                    if (historyList != null && !historyList.isEmpty()) {
                        hasHistory = true;
                        text.append(win).append(":").append(lose);
                        for (Object obj : historyList) {
                            JSONObject history = null;
                            if (obj instanceof JSONObject) {
                                history = (JSONObject) obj;
                            } else if (obj instanceof String) {
                                history = (JSONObject) parser.parse((String) obj);
                            }
                            if (history != null) {
                                Object tsObj = history.get("timestamp");
                                long ts = tsObj instanceof Number ? ((Number) tsObj).longValue() : 0L;
                                text.append("\n").append(String.valueOf(history.get("event"))).append(" ")
                                        .append(TimeUtil.getTimeLeft(ts));
                            }
                        }
                    }
                }
            } catch (Exception e) {
                Logger.logException(SuperRankRepository.class, e, "Lỗi parse history super rank id=" + superRankbuilder.getId());
            }

            if (!hasHistory) {
                text.append("Thắng/Thua: ").append(win).append("/").append(lose);
            }

            superRankbuilder.setInfo(text.toString());
        }

        return superRankbuilder;
    }

    public static void updatePlayer(Player player) {
        if (player != null && player.idMark != null && player.idMark.isLoadedAllDataPlayer()) {
            try {
                updateData(player);
                PlayerRepository.updateInventory(player);
            } catch (Exception e) {
                Logger.logException(SuperRankRepository.class, e, "Lỗi updatePlayer super rank=" + player.name);
            }
        }
    }

    public static void loadData(Player player) {
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("SELECT " + SELECT_COLS + " FROM super_rank WHERE player_id = ?", player.id);
            if (rs.first()) {
                player.superRank.rank = rs.getInt("rank");
                player.superRank.lastPKTime = rs.getLong("last_pk_time");
                player.superRank.lastRewardTime = rs.getLong("last_reward_time");
                player.superRank.ticket = rs.getInt("ticket");
                player.superRank.winStreak = rs.getInt("win_streak");
                player.superRank.win = rs.getInt("win");
                player.superRank.lose = rs.getInt("lose");

                String historyStr = rs.getString("history");
                if (historyStr != null && !historyStr.isEmpty()) {
                    JSONParser parser = new JSONParser();
                    JSONArray history = (JSONArray) parser.parse(historyStr);
                    if (history != null) {
                        for (Object doc : history) {
                            JSONObject obj = null;
                            if (doc instanceof JSONObject) {
                                obj = (JSONObject) doc;
                            } else if (doc instanceof String) {
                                obj = (JSONObject) parser.parse((String) doc);
                            }
                            if (obj != null) {
                                String event = (String) obj.get("event");
                                Object tsObj = obj.get("timestamp");
                                long timestamp = tsObj instanceof Number ? ((Number) tsObj).longValue() : 0L;
                                player.superRank.history.add(event);
                                player.superRank.lastTime.add(timestamp);
                            }
                        }
                    }
                }
            }

            if (Util.isAfterMidnight(player.superRank.lastPKTime)) {
                if (player.superRank.ticket < 3) {
                    player.superRank.ticket++;
                }
                player.superRank.lastPKTime = System.currentTimeMillis();
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi loadData super rank player=" + player.name);
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
    }

    public static int getRank(int playerId) {
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("SELECT rank FROM super_rank WHERE player_id = ?", playerId);
            if (rs.first()) {
                return rs.getInt("rank");
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi getRank playerId=" + playerId);
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
        return getCurrentHighestRank() + 1;
    }

    public static int getCurrentHighestRank() {
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeQuery("SELECT rank FROM super_rank ORDER BY rank DESC LIMIT 1");
            if (rs.first()) {
                return rs.getInt("rank");
            }
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi getCurrentHighestRank");
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
        return 0;
    }

    public static void insertData(Player player) {
        JSONArray historyList = new JSONArray();
        for (int i = 0; i < player.superRank.history.size(); i++) {
            JSONObject history = new JSONObject();
            history.put("event", player.superRank.history.get(i));
            long ts = (i < player.superRank.lastTime.size()) ? player.superRank.lastTime.get(i) : player.superRank.lastPKTime;
            history.put("timestamp", ts);
            historyList.add(history);
        }
        JSONObject info = new JSONObject();
        info.put("head", player.getHead());
        info.put("body", player.getBody());
        info.put("leg", player.getLeg());
        info.put("hp", player.nPoint.hpMax);
        info.put("dame", player.nPoint.dame);
        info.put("def", player.nPoint.def);
        try {
            LocalManager.executeUpdate("INSERT INTO `super_rank` (`player_id`, `rank`, `name`, `info`, `last_pk_time`, `last_reward_time`, `ticket`, `win_streak`, `win`, `lose`, `history`)"
                    + " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    player.id,
                    player.superRank.rank,
                    player.name,
                    info.toString(),
                    player.superRank.lastPKTime,
                    player.superRank.lastRewardTime,
                    player.superRank.ticket,
                    player.superRank.winStreak,
                    player.superRank.win,
                    player.superRank.lose,
                    historyList.toString());
            Logger.success(player.name + ": Data inserted successfully....\n");
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi insert super rank player=" + player.name);
        }
    }

    public static String buildInfoJson(Player player) {
        JSONObject info = new JSONObject();
        info.put("head", player.getHead());
        info.put("body", player.getBody());
        info.put("leg", player.getLeg());
        info.put("hp", player.nPoint != null ? player.nPoint.hpMax : 0);
        info.put("dame", player.nPoint != null ? player.nPoint.dame : 0);
        info.put("def", player.nPoint != null ? player.nPoint.def : 0);
        return info.toString();
    }

    public static String buildHistoryJson(Player player) {
        JSONArray historyList = new JSONArray();
        if (player.superRank != null) {
            for (int i = 0; i < player.superRank.history.size(); i++) {
                JSONObject history = new JSONObject();
                history.put("event", player.superRank.history.get(i));
                long ts = (i < player.superRank.lastTime.size()) ? player.superRank.lastTime.get(i) : player.superRank.lastPKTime;
                history.put("timestamp", ts);
                historyList.add(history);
            }
        }
        return historyList.toString();
    }

    public static void updateData(Player player) {
        if (player == null || player.superRank == null) {
            return;
        }
        updateDataSnapshot(
                player.id,
                player.name,
                player.superRank.rank,
                buildInfoJson(player),
                player.superRank.lastPKTime,
                player.superRank.lastRewardTime,
                player.superRank.ticket,
                player.superRank.winStreak,
                player.superRank.win,
                player.superRank.lose,
                buildHistoryJson(player)
        );
    }

    public static void updateDataSnapshot(long playerId, String playerName, int rank, String infoJson,
            long lastPKTime, long lastRewardTime, int ticket, int winStreak, int win, int lose, String historyJson) {
        try {
            LocalManager.executeUpdate("UPDATE `super_rank` SET `rank` = ?, `name` = ?, `info` = ?,"
                    + " last_pk_time = ?, last_reward_time = ?, `ticket` = ?, `win_streak` = ?, `win` = ?, `lose` = ?, `history` = ? WHERE `player_id` = ?",
                    rank,
                    playerName,
                    infoJson,
                    lastPKTime,
                    lastRewardTime,
                    ticket,
                    winStreak,
                    win,
                    lose,
                    historyJson,
                    playerId);
            Logger.success(Logger.PURPLE + playerName + ": Data update successfully....\n");
        } catch (Exception e) {
            Logger.logException(SuperRankRepository.class, e, "Lỗi update super rank player=" + playerName);
        }
    }
}
