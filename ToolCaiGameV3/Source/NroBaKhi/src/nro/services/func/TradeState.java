package nro.services.func;

/**
 * Finite State Machine governing two-player Trade lifecycle transitions.
 */
public enum TradeState {
    OPEN,
    LOCKED_ONE,
    LOCKED_BOTH,
    ACCEPTED_ONE,
    COMMITTING,
    COMPLETED,
    CANCELLED;

    public boolean canModifyItems() {
        return this == OPEN || this == LOCKED_ONE;
    }

    public boolean canLock() {
        return this == OPEN || this == LOCKED_ONE;
    }

    public boolean canAccept() {
        return this == LOCKED_BOTH || this == ACCEPTED_ONE;
    }

    public boolean canCancel() {
        return this != COMMITTING && this != COMPLETED && this != CANCELLED;
    }

    public boolean isTerminal() {
        return this == COMPLETED || this == CANCELLED;
    }
}
