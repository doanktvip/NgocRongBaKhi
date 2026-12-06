package nro.repositories.interfaces;

import nro.repositories.ServerRepository.ServerInfo;

/**
 * Interface chuẩn cho ServerRepository (bảng servers trong nrobakhi_common).
 */
public interface IServerRepository {
    ServerInfo findById(int serverId);
}
