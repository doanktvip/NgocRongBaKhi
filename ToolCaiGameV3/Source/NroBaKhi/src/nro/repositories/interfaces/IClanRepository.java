package nro.repositories.interfaces;

import java.sql.Connection;
import java.sql.SQLException;
import java.util.List;
import nro.models.clan.Clan;

/**
 * Interface chuẩn cho ClanRepository
 */
public interface IClanRepository {
    void loadAll(Connection con) throws SQLException;
    void insertClan(Clan clan, String member, String thongTinLeader);
    void updateClan(Clan clan, String member, String thongTinLeader);
    void saveAllClans(List<Clan> clans);
    void deleteClan(int clanId);
    void updateLastTimeOpenDoanhTrai(int clanId, long time);
}
