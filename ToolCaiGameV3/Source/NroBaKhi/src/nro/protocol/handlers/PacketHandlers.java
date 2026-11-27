package nro.protocol.handlers;

import nro.protocol.router.PacketRouter;

/**
 * Master registry for all decoupled network packet handlers.
 * Groups:
 * 1. Authentication & System (AuthPacketHandlers)
 * 2. Movement & Map (MovementPacketHandlers)
 * 3. Combat & Skills (CombatPacketHandlers)
 * 4. Inventory, Items & Shop (InventoryPacketHandlers)
 * 5. Social, Clan, Chat & Trade (SocialPacketHandlers)
 * 6. NPC & Menu (NpcPacketHandlers)
 * 7. Minigame & Input (MinigamePacketHandlers)
 * 8. Utility, Radar, Pet & Effects (UtilityPacketHandlers)
 *
 * @author By Antigravity
 */
public final class PacketHandlers {

    private PacketHandlers() {
    }

    public static void registerAll(PacketRouter router) {
        AuthPacketHandlers.register(router);
        MovementPacketHandlers.register(router);
        CombatPacketHandlers.register(router);
        InventoryPacketHandlers.register(router);
        SocialPacketHandlers.register(router);
        NpcPacketHandlers.register(router);
        MinigamePacketHandlers.register(router);
        UtilityPacketHandlers.register(router);
    }
}
