// package nro.models.account;

// import nro.repositories.AccountRepository.AccountRecord;

// public final class AccountContext {
//     public final int accountId;
//     public final String username;
//     public final boolean admin;
//     public final long createTime;
//     public final long lastTimeLogout;
//     public volatile boolean actived;
//     public volatile int vnd;
//     public volatile int tongnap;
//     public volatile int hongNgoc;
//     public volatile String pinHash;
//     public volatile boolean pinUnlocked;

//     public AccountContext(String username, AccountRecord acc) {
//         this.accountId = acc.id();
//         this.username = username;
//         this.admin = acc.isAdmin();
//         this.createTime = acc.createTime();
//         this.lastTimeLogout = acc.lastTimeLogout();
//         this.actived = acc.active();
//         this.vnd = acc.vnd();
//         this.tongnap = acc.tongnap();
//         this.hongNgoc = acc.hongNgoc();
//         this.pinHash = acc.pinHash();
//         this.pinUnlocked = !acc.isAdmin() && acc.pinUnlocked();
//     }

//     public boolean isPinLocked() {
//         return pinHash != null && !pinHash.isEmpty() && !pinUnlocked;
//     }
// }