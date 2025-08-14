// SPDX-License-Identifier: MIT
pragma solidity ^0.8.30;

/// @title Car Wash Sample | Laravel Integration Example
/// @notice This contract was created to illustrate performing operations via the RPC API.
/// The contract was connected to via the Laravel project, and records were entered and read.
/// If you'd like to see the project details, I've included a link to GitHub.
/// @author Furkan Damar | https://www.linkedin.com/in/furkan-damar-2b96ab99
/// https://github.com/furkandamar/laravel-web3-sample

contract CarWash {
    uint256 public constant WASH_PRICE = 0.01 ether;

    struct Wash {
        address customer;
        uint64  timestamp; 
    }

    
    Wash[] private _washes;
    
    mapping(address => uint256[]) private _byUserIndex;

    event Washed(address indexed customer, uint256 indexed washId, uint256 amount, uint64 at);

    
    function wash() external payable {
        require(msg.value == WASH_PRICE, "Incorrect ETH amount (need 0.01 ETH)");

        uint256 washId = _washes.length;
        _washes.push(Wash({
            customer: msg.sender,
            timestamp: uint64(block.timestamp)
        }));
        _byUserIndex[msg.sender].push(washId);

        emit Washed(msg.sender, washId, msg.value, uint64(block.timestamp));
    }

    function totalWashes() external view returns (uint256) {
        return _washes.length;
    }

    function getWashes(uint256 offset, uint256 limit) external view  returns (address[] memory customers, uint64[] memory timestamps) {
        uint256 n = _washes.length;
        require(offset < n, "offset out of bounds");
          
        uint256 end = offset + limit;
        if (end > n) end = n;

        uint256 len = end - offset;
        customers = new address[](len);
        timestamps = new uint64[](len);

        for (uint256 i = 0; i < len; i++) {
            Wash memory w = _washes[offset + i];
            customers[i] = w.customer;
            timestamps[i] = w.timestamp;
        }
    }

    function getWashesByAddress(address user, uint256 offset, uint256 limit) external view returns (address[] memory customers, uint64[] memory timestamps) {
        uint256 n = _byUserIndex[user].length;
        require(offset < n, "offset out of bounds");

        uint256 end = offset + limit;
        if (end > n) end = n;

        uint256 len = end - offset;
        customers = new address[](len);
        timestamps = new uint64[](len);

        for (uint256 i = 0; i < len; i++) {
            uint256 globalIdx = _byUserIndex[user][offset + i];
            Wash memory w = _washes[globalIdx];
            customers[i] = w.customer;
            timestamps[i] = w.timestamp;
        }
    }

    receive() external payable {
        revert("Use wash()");
    }
    fallback() external payable {
        revert("Use wash()");
    }
}
